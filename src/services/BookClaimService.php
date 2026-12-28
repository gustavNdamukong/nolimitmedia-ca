<?php

  namespace Dorguzen\Services;

  use Dorguzen\Models\BookClaim;

  /**
   * BookClaimService
   *
   * Checks a claim for a book's free digital edition and, if it passes, saves it.
   * The controller only passes the form in and shows the result.
   */
  class BookClaimService
  {
      public const LINK_DAYS        = 7;    // download links stop working after this many days
      public const MAX_DOWNLOADS    = 10;   // downloads allowed per claim (PDF and EPUB together)
      private const MAX_WRONG       = 5;    // wrong answers allowed...
      private const WRONG_MINUTES   = 15;   // ...in this many minutes, per visitor
      private const MAX_CLAIMS_IP   = 3;    // successful claims per internet address per day
      public const EMAIL_LINKS      = false; // true = also email the download page (off: live email to outside addresses is unreliable, see docs)

      /**
       * Returns ['ok' => true, 'token' => '…', 'email' => '…'] when the claim is saved,
       * or ['ok' => false, 'error' => 'message for the visitor'] when it is not.
       */
      public function claim(string $slug, array $book, int $page, string $answer,
                            string $order, string $email, string $ip): array
      {
          // 1. Too many wrong answers lately? Ask them to wait.
          if ($this->tooManyWrongAnswers()) {
              return $this->fail('Too many wrong answers. Please wait ' . self::WRONG_MINUTES . ' minutes and try again.');
          }

          // 2. Order number: three digits, seven digits, seven digits, with dashes.
          $order = trim($order);
          if (!preg_match('/^\d{3}-\d{7}-\d{7}$/', $order)) {
              return $this->fail('That order number does not look right. It should look like 123-1234567-1234567.');
          }

          // 3. Email address.
          $email = trim($email);
          if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
              return $this->fail('Please enter a valid email address.');
          }

          // 4. The answer, checked against the page WE chose (kept in the session).
          $questions = $book['questions'];
          if ($page === 0 || !$questions::isCorrect($page, $answer)) {
              $this->recordWrongAnswer();
              return $this->fail('That is not quite right. Check the first three words on the page, and try again with the new question below.');
          }

          $claims = container(BookClaim::class);

          // 5. One claim per order number per book.
          $existing = $claims->query(
              'SELECT book_claim_email, book_claim_token, book_claim_expires_at FROM book_claims WHERE book_claim_book = ? AND book_claim_order_number = ?',
              [$slug, $order]
          );
          
          // The same buyer again (same book, order number and email)
          if (!empty($existing) && strcasecmp($existing[0]['book_claim_email'], $email) === 0) {
              $first = $existing[0];

              if (strtotime($first['book_claim_expires_at']) < time()) {
                  return $this->fail('Your download links for this order have expired. Please contact us and we will help.');
              }

              // Within 2 minutes it is a double-click: don't send a second email.
              // Later than that, they have probably lost the email: send it again.
              $secondsAgo = time() - strtotime($first['book_claim_expires_at']) + self::LINK_DAYS * 86400;

              return ['ok' => true, 'token' => $first['book_claim_token'], 'email' => $email,
                      'repeat' => $secondsAgo < 120];
          }

          if (!empty($existing)) {
              return $this->fail('This order number has already been used to claim this book. If you think that is a mistake, please contact us.');
          }

          // 6. No more than a few claims a day from one internet address.
          // created_at is written by MySQL's clock, so let MySQL do the comparison too
          $fromIp = $claims->query(
              'SELECT COUNT(*) AS n FROM book_claims WHERE book_claim_ip = ? AND created_at > NOW() - INTERVAL 1 DAY',
              [$ip]
          );

          if (!empty($fromIp) && (int) $fromIp[0]['n'] >= self::MAX_CLAIMS_IP) {
              return $this->fail('Too many claims from your connection today. Please try again tomorrow.');
          }

          // 7. All good: save the claim with a long random token for the download link.
          $token = bin2hex(random_bytes(32));     // 64 characters, impossible to guess

          $record = container(BookClaim::class);
          $record->book_claim_email        = $email;
          $record->book_claim_book         = $slug;
          $record->book_claim_order_number = $order;
          $record->book_claim_token        = $token;
          $record->book_claim_expires_at   = date('Y-m-d H:i:s', strtotime('+' . self::LINK_DAYS . ' days'));
          $record->book_claim_ip           = $ip;

          if (!$record->save()) {
              return $this->fail('Sorry, something went wrong on our side. Please try again in a minute.');
          }

          unset($_SESSION['bookClaimWrong']);      // a success clears the wrong-answer count
          return ['ok' => true, 'token' => $token, 'email' => $email];
      }


      /**
       * Checks a download code without using it up.
       * Returns ['ok' => true, 'id' => 5, 'book' => 'jsbp', 'expires' => '2027-01-04 10:00:00', 'left' => 9]
       * or ['ok' => false, 'error' => 'message'].
       */
      public function checkDownload(string $token): array
      {
          // A real code is exactly 64 characters, 0-9 and a-f. Anything else: stop here.
          if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
              return $this->fail('That download link is not valid. Please fill in the form again to get your copy.');
          }

          $rows = container(BookClaim::class)->query(
              'SELECT book_claim_id, book_claim_book, book_claim_expires_at, book_claim_downloads
               FROM book_claims WHERE book_claim_token = ?',
              [$token]
          );

          if (empty($rows)) {
              return $this->fail('That download link is not valid. Please fill in the form again to get your copy.');
          }

          $claim = $rows[0];

          // book_claim_expires_at was written by PHP, so PHP's clock checks it
          if (strtotime($claim['book_claim_expires_at']) < time()) {
              return $this->fail('Your download page has expired. Please contact us if you still need your copy.');
          }

          $left = self::MAX_DOWNLOADS - (int) $claim['book_claim_downloads'];
          if ($left <= 0) {
              return $this->fail('You have used all ' . self::MAX_DOWNLOADS . ' downloads. Please contact us if you need help.');
          }

          return ['ok' => true, 'id' => (int) $claim['book_claim_id'], 'book' => $claim['book_claim_book'],
                  'expires' => $claim['book_claim_expires_at'], 'left' => $left];
      }


      /**
       * Checks a download code and, if it is still good, counts one download.
       */
      public function useDownload(string $token): array
      {
          $claim = $this->checkDownload($token);

          if ($claim['ok']) {
              container(BookClaim::class)->query(
                  'UPDATE book_claims SET book_claim_downloads = book_claim_downloads + 1 WHERE book_claim_id = ?',
                  [$claim['id']]
              );
          }

          return $claim;
      }


      /**
       * A signature for the question shown on the form, made with a secret kept in the
       * visitor's session. If someone changes the page number, the signature won't match.
       */
      public function signQuestion(string $slug, int $page): string
      {
          $_SESSION['bookClaimKey'] ??= bin2hex(random_bytes(32));
          return hash_hmac('sha256', $slug . '|' . $page, $_SESSION['bookClaimKey']);
      }

      /**
       * The page from the form if its signature is genuine, otherwise 0 (which fails the answer check).
       */
      public function verifiedPage(string $slug, int $page, string $signature): int
      {
          $key = $_SESSION['bookClaimKey'] ?? '';
          if ($key === '' || !hash_equals(hash_hmac('sha256', $slug . '|' . $page, $key), $signature)) {
              return 0;
          }
          return $page;
      }

      private function fail(string $message): array
      {
          return ['ok' => false, 'error' => $message];
      }

      // Wrong answers are counted in the visitor's session: a list of times.
      private function recordWrongAnswer(): void
      {
          $_SESSION['bookClaimWrong'][] = time();
      }

      private function tooManyWrongAnswers(): bool
      {
          $since  = time() - self::WRONG_MINUTES * 60;
          $recent = array_filter($_SESSION['bookClaimWrong'] ?? [], fn ($t) => $t > $since);
          $_SESSION['bookClaimWrong'] = array_values($recent);   // forget the old ones

          return count($recent) >= self::MAX_WRONG;
      }
  }