<?php

  namespace Dorguzen\Views;

  /**
   * /books/download/{token}: a buyer's own download page.
   * Reached straight after a successful claim; the address is secret (the 64-character code).
   */
  class bookDownload extends \Dorguzen\Core\DGZ_HtmlView
  {
      public function show(array $viewModel = []): void
      {
          extract($viewModel); // $slug, $book, $token, $expires, $left
          $base  = $this->controller->config->getFileRootPath();
          $title = htmlspecialchars($book['title']);
          $link  = $base . 'books/download/' . htmlspecialchars($token);
          $until = date('j F Y', strtotime($expires));

          $this->addMetadata([
              '<title>Download: ' . $title . ' | Nolimit Media Press</title>',
              '<meta name="robots" content="noindex, nofollow">',
          ]);
      ?>

      <!-- ══ PAGE HERO ══════════════════════════════════════════════ -->
      <section class="nlm-page-hero" style="padding-top: calc(var(--nlm-header-h) + 50px);">
          <div class="nlm-page-hero-content container">
              <span class="nlm-label" style="color:rgba(255,255,255,.7);"><?= $title ?></span>
              <h1>Your digital edition is ready</h1>
              <p>Thank you for buying the printed book. Here are your free copies.</p>
          </div>
      </section>

      <!-- ══ THE DOWNLOADS ══════════════════════════════════════════ -->
      <section class="nlm-section">
          <div class="container text-center" style="max-width:720px;">
              <img src="<?= $base . htmlspecialchars($book['cover']) ?>" alt="<?= $title ?> book cover"
                   style="width:160px; border-radius:6px; box-shadow:0 10px 30px rgba(0,0,0,.25); margin-bottom:2rem;">

              <div style="display:flex; gap:1rem; justify-content:center; flex-wrap:wrap; margin-bottom:2rem;">
                  <a href="<?= $link ?>/pdf" class="nlm-btn nlm-btn-red" style="font-size:1.2rem; padding:1rem 2.2rem;">
                      Download the PDF
                  </a>
                  <a href="<?= $link ?>/epub" class="nlm-btn nlm-btn-red" style="font-size:1.2rem; padding:1rem 2.2rem;">
                      Download the EPUB
                  </a>
              </div>

              <p style="color:var(--nlm-text); margin-bottom:1rem;">
                  The <strong>PDF</strong> reads well on a computer or tablet.
                  The <strong>EPUB</strong> is for e-readers and reading apps such as Apple Books, Kobo and Google Play Books.
              </p>

              <p style="color:var(--nlm-text); margin-bottom:1rem;">
                  This page works until <strong><?= $until ?></strong>, for
                  <strong><?= (int) $left ?> more download<?= $left === 1 ? '' : 's' ?></strong>
                  (PDF and EPUB together). Save the files somewhere safe.
              </p>

              <p style="color:var(--nlm-text); margin-bottom:1rem;">
                  <strong>Bookmark this page</strong> to come back to it. If you lose it, fill in the
                  <a href="<?= $base ?>books/<?= htmlspecialchars($slug) ?>/claim">form</a> again with the
                  same order number and email address, and it will bring you back here.
              </p>

              <p style="color:var(--nlm-text);">
                  Your copy is for your own use, so please do not share it. Happy coding!
              </p>
          </div>
      </section>

      <?php
      }
  }
