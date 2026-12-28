<?php

  namespace Dorguzen\Controllers;

  use Dorguzen\Core\DGZ_View;
  use Dorguzen\Core\DGZ_Controller;
  use Dorguzen\Services\BookCatalogue;
  use Dorguzen\Services\BookClaimService;
  use Dorguzen\Core\DGZ_Messenger;

  class BooksController extends DGZ_Controller
  {
      public function __construct()
      {
          parent::__construct();
      }

      public function getDefaultAction(): string
      {
          return 'index';
      }

      /**
       * /books: the list of all our books.
       */
      public function index(): void
      {
          $view = DGZ_View::getView('books', $this, 'html');
          $this->setLayoutDirectory($this->config->getConfig()['layoutDirectory']);
          $this->setLayoutView($this->config->getConfig()['defaultLayout']);
          $this->setPageTitle('Books');
          $view->show(['books' => BookCatalogue::all()]);
      }

      /**
       * /books/{book}: one book's own page, e.g. /books/jsbp
       * No type on $slug: Dorguzen only passes URL values to untyped parameters
       */
      public function show($slug = ''): void
      {
        $slug = (string) $slug;
        $book = BookCatalogue::find($slug);

        // Unknown address, e.g. /books/xyz: send the visitor to the list instead
        if ($book === null) {
            header('Location: ' . $this->config->getFileRootPath() . 'books');
            exit;
        }

        $view = DGZ_View::getView('book', $this, 'html');
        $this->setLayoutDirectory($this->config->getConfig()['layoutDirectory']);
        $this->setLayoutView($this->config->getConfig()['defaultLayout']);
        $this->setPageTitle($book['title']);
        $view->show(['slug' => $slug, 'book' => $book]);
      }

      /**
       * /books/{book}/claim: the form for the free digital edition.
       * Picks a random page and remembers it in the session, so the answer
       * is checked against the question this visitor was actually shown.
       */
      public function claimForm($slug = ''): void
      {
          $slug = (string) $slug;
          $book = BookCatalogue::find($slug);

          if ($book === null) {
              header('Location: ' . $this->config->getFileRootPath() . 'books');
              exit;
          }

          $questions = $book['questions'];          // e.g. JsbpQuestions::class
          $page      = $questions::randomPage();
          $signature = container(BookClaimService::class)->signQuestion($slug, $page);

          $view = DGZ_View::getView('bookClaim', $this, 'html');
          $this->setLayoutDirectory($this->config->getConfig()['layoutDirectory']);
          $this->setLayoutView($this->config->getConfig()['defaultLayout']);
          $this->setPageTitle('Free digital edition: ' . $book['title']);
          $view->show(['slug' => $slug, 'book' => $book, 'page' => $page, 'signature' => $signature]);
      }


      /**
       * POST /books/{book}/claim: receives the form and asks BookClaimService to check it.
       */
      public function claim($slug = ''): void
      {
          $slug = (string) $slug;
          $book = BookCatalogue::find($slug);

          if ($book === null) {
              header('Location: ' . $this->config->getFileRootPath() . 'books');
              exit;
          }

          $service = container(BookClaimService::class);

          // The page we asked about, accepted only if its signature is genuine
          $page = $service->verifiedPage($slug, (int) ($_POST['page'] ?? 0), (string) ($_POST['signature'] ?? ''));

          $email = $_POST['email'] ?? '';
          $order = $_POST['order'] ?? '';

          $result  = $service->claim($slug, $book, $page, $_POST['answer'] ?? '',
                                     $order, $email, $_SERVER['REMOTE_ADDR'] ?? '');

          if (!$result['ok']) {
              // Keep what they typed (not the answer), show the reason, back to the form
              $_SESSION['bookClaimOld'][$slug] = ['email' => $email, 'order' => $order];
              $this->addErrors($result['error'], 'Not yet');
              $this->redirect('books', $slug . '/claim');
          }


          // Optional: also email the link to their download page (switched off for now, see EMAIL_LINKS)
          if (BookClaimService::EMAIL_LINKS && empty($result['repeat'])) {
              $link = $this->config->getHomePage() . '/books/download/' . $result['token'];

              (new DGZ_Messenger())->sendEmail(
                  toEmail:  $result['email'],
                  subject:  'Your digital edition of ' . $book['title'],
                  data:     [
                      'heading'      => 'Your free digital edition',
                      'bookTitle'    => $book['title'],
                      'pdfUrl'       => $link . '/pdf',
                      'epubUrl'      => $link . '/epub',
                      'days'         => BookClaimService::LINK_DAYS,
                      'maxDownloads' => BookClaimService::MAX_DOWNLOADS,
                  ],
                  template: 'book-download-links',
              );
          }

          // Straight to their own download page
          $this->redirect('books', 'download/' . $result['token']);
      }


      /**
       * /books/download/{token}: the buyer's own download page, with the PDF and EPUB buttons.
       */
      public function downloadPage($token = ''): void
      {
          $token = (string) $token;
          $claim = container(BookClaimService::class)->checkDownload($token);

          if (!$claim['ok']) {
              $this->addErrors($claim['error'], 'Download not available');
              $this->redirect('books');
          }

          $book = BookCatalogue::find($claim['book']);

          $view = DGZ_View::getView('bookDownload', $this, 'html');
          $this->setLayoutDirectory($this->config->getConfig()['layoutDirectory']);
          $this->setLayoutView($this->config->getConfig()['defaultLayout']);
          $this->setPageTitle('Download: ' . $book['title']);
          $view->show(['slug' => $claim['book'], 'book' => $book, 'token' => $token,
                       'expires' => $claim['expires'], 'left' => $claim['left']]);
      }


      /**
       * /books/download/{token}/pdf and /epub: the buttons on the download page.
       */
      public function downloadPdf($token = ''): void
      {
          $this->sendBookFile((string) $token, 'pdf');
      }

      public function downloadEpub($token = ''): void
      {
          $this->sendBookFile((string) $token, 'epub');
      }

      /**
       * Checks the link and, if it is good, sends the file from the private folder.
       */
      private function sendBookFile(string $token, string $format): void
      {
          $result = container(BookClaimService::class)->useDownload($token);

          if (!$result['ok']) {
              $this->addErrors($result['error'], 'Download not available');
              $this->redirect('books');
          }

          $book = BookCatalogue::find($result['book']);
          $name = $book['files'][$format] ?? '';
          $path = dirname(__DIR__, 2) . '/storage/books/' . $result['book'] . '/' . $name;

          if ($name === '' || !is_file($path)) {
              $this->addErrors('Sorry, that file is missing on our side. Please contact us.', 'Download not available');
              $this->redirect('books');
          }

          // Throw away anything already waiting to be sent, so only the file goes out
          while (ob_get_level() > 0) {
              ob_end_clean();
          }

          header('Content-Type: ' . ($format === 'pdf' ? 'application/pdf' : 'application/epub+zip'));
          header('Content-Disposition: attachment; filename="' . $name . '"');
          header('Content-Length: ' . filesize($path));
          header('X-Robots-Tag: noindex');
          readfile($path);
          exit;
      }
  }