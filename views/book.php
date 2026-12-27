<?php

  namespace Dorguzen\Views;

  class book extends \Dorguzen\Core\DGZ_HtmlView
  {
      public function show(array $viewModel = []): void
      {
          extract($viewModel); // $slug, $book
          $base  = $this->controller->config->getFileRootPath();
          $title = htmlspecialchars($book['title']);

          $this->addMetadata([
              '<title>' . $title . ': ' . htmlspecialchars($book['subtitle']) . ' | Nolimit Media Press</title>',
              '<meta name="description" content="' . htmlspecialchars($book['headline']) . '. ' . $title . ' by ' . htmlspecialchars($book['author']) . '.">',
              '<link rel="canonical" href="https://nolimitmedia.ca/books/' . htmlspecialchars($slug) . '">',
              '<meta property="og:title" content="' . $title . '">',
              '<meta property="og:type" content="book">',
          ]);
      ?>

      <!-- ══ PAGE HERO ══════════════════════════════════════════════ -->
      <section class="nlm-page-hero" style="padding-top: calc(var(--nlm-header-h) + 50px);">
          <div class="nlm-page-hero-content container">
              <span class="nlm-label" style="color:rgba(255,255,255,.7);">Nolimit Media Press</span>
              <h1><?= $title ?></h1>
              <p><?= htmlspecialchars($book['subtitle']) ?></p>
              <div class="nlm-breadcrumb">
                  <a href="<?= $base ?>">Home</a>
                  <span>/</span>
                  <a href="<?= $base ?>books">Books</a>
                  <span>/</span>
                  <span style="color:#fff;"><?= $title ?></span>
              </div>
          </div>
      </section>

      <!-- ══ THE BOOK ═══════════════════════════════════════════════ -->
      <section class="nlm-section">
          <div class="container">
              <div class="row align-items-start g-5">
                  <div class="col-lg-4 text-center">
                      <img src="<?= $base . htmlspecialchars($book['cover']) ?>"
                           alt="<?= $title ?> book cover"
                           style="width:100%; max-width:320px; border-radius:6px; box-shadow:0 10px 30px rgba(0,0,0,.25);">
                      <p style="color:var(--nlm-text); margin-top:1rem;">
                          by <?= htmlspecialchars($book['author']) ?> · <?= (int) $book['pages'] ?> pages
                      </p>
                  </div>
                  <div class="col-lg-8">
                      <h2 class="nlm-heading"><?= htmlspecialchars($book['headline']) ?></h2>
                      <?php foreach ($book['about'] as $paragraph): ?>
                          <p style="color:var(--nlm-text); margin-bottom:1.1rem;"><?= htmlspecialchars($paragraph) ?></p>
                      <?php endforeach; ?>

                      <?php if ($book['amazonUrl'] !== ''): ?>
                          <a href="<?= htmlspecialchars($book['amazonUrl']) ?>" class="nlm-btn nlm-btn-red"
                             target="_blank" rel="noopener">Buy on Amazon</a>
                      <?php else: ?>
                          <span class="nlm-btn" style="background:#ccc; color:#555; cursor:default;">Coming soon to Amazon</span>
                      <?php endif; ?>
                  </div>
              </div>
          </div>
      </section>

      <!-- ══ FREE DIGITAL EDITION ═══════════════════════════════════ -->
      <section class="nlm-cta-banner">
          <div class="container">
              <div class="nlm-cta-banner-content">
                  <h2>Bought the printed book?</h2>
                  <p style="max-width:640px; margin-left:auto; margin-right:auto;">
                      Your copy comes with the digital edition (PDF and EPUB) free of charge.
                      Answer one quick question from the book, and we will email you the download links.
                  </p>
                  <a href="<?= $base ?>books/<?= htmlspecialchars($slug) ?>/claim" class="nlm-btn nlm-btn-red"
                     style="font-size:1.25rem; padding:1rem 2.4rem;">Get your free digital edition</a>
              </div>
          </div>
      </section>

      <?php
      }
  }