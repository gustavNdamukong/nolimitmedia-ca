<?php

  namespace Dorguzen\Views;

  class bookClaim extends \Dorguzen\Core\DGZ_HtmlView
  {
      public function show(array $viewModel = []): void
      {
          extract($viewModel); // $slug, $book, $page, $signature
          $base  = $this->controller->config->getFileRootPath();
          $title = htmlspecialchars($book['title']);

          // If the last attempt failed, refill what the visitor typed (not the answer)
          $old = $_SESSION['bookClaimOld'][$slug] ?? ['email' => '', 'order' => ''];
          unset($_SESSION['bookClaimOld'][$slug]);

          $this->addMetadata([
              '<title>Free digital edition: ' . $title . ' | Nolimit Media Press</title>',
              '<meta name="robots" content="noindex">',
          ]);
      ?>

      <!-- ══ PAGE HERO ══════════════════════════════════════════════ -->
      <section class="nlm-page-hero" style="padding-top: calc(var(--nlm-header-h) + 50px);">
          <div class="nlm-page-hero-content container">
              <span class="nlm-label" style="color:rgba(255,255,255,.7);"><?= $title ?></span>
              <h1>Your free digital edition</h1>
              <p>For buyers of the printed book: the PDF and EPUB, free of charge.</p>
              <div class="nlm-breadcrumb">
                  <a href="<?= $base ?>books">Books</a>
                  <span>/</span>
                  <a href="<?= $base ?>books/<?= htmlspecialchars($slug) ?>"><?= $title ?></a>
                  <span>/</span>
                  <span style="color:#fff;">Digital edition</span>
              </div>
          </div>
      </section>

      <!-- ══ THE FORM ═══════════════════════════════════════════════ -->
      <section class="nlm-section">
          <div class="container" style="max-width:640px;">
              <form method="post" action="<?= $base ?>books/<?= htmlspecialchars($slug) ?>/claim">
                  <input type="hidden" name="_csrf_token" value="<?= getCsrfToken() ?>">
                  <input type="hidden" name="page" value="<?= (int) $page ?>">
                  <input type="hidden" name="signature" value="<?= htmlspecialchars($signature) ?>">

                  <div class="mb-4">
                      <label for="answer" class="form-label" style="font-weight:600;">
                          1. Open your book: what are the first three words on page <?= (int) $page ?>?
                      </label>
                      <input type="text" id="answer" name="answer" class="form-control" required
                             autocomplete="off" placeholder="The first three words">
                  </div>

                  <div class="mb-4">
                      <label for="order" class="form-label" style="font-weight:600;">2. Your Amazon order number</label>
                      <input type="text" id="order" name="order" class="form-control" required
                             value="<?= htmlspecialchars($old['order']) ?>"
                             placeholder="123-1234567-1234567"
                             pattern="\s*\d{3}-\d{7}-\d{7}\s*"
                             title="Three digits, a dash, seven digits, a dash, seven digits">
                      <div class="form-text">
                          You will find it in Amazon under Your Orders, and in your order confirmation email.
                      </div>
                  </div>

                  <div class="mb-4">
                      <label for="email" class="form-label" style="font-weight:600;">3. Your email address</label>
                      <input type="email" id="email" name="email" class="form-control" required
                             value="<?= htmlspecialchars($old['email']) ?>">
                      <div class="form-text">
                          So we can help you if anything goes wrong. We use it for nothing else.
                      </div>
                  </div>

                  <button type="submit" class="nlm-btn nlm-btn-red" style="font-size:1.15rem; padding:.9rem 2.2rem;">
                      Get my digital edition
                  </button>
              </form>
          </div>
      </section>

      <?php
      }
  }