<?php

  namespace Dorguzen\Views;

  class books extends \Dorguzen\Core\DGZ_HtmlView
  {
      public function show(array $viewModel = []): void
      {
          extract($viewModel); // $books
          $base = $this->controller->config->getFileRootPath();

          $this->addMetadata([
              '<title>Books by Nolimit Media Press</title>',
              '<meta name="description" content="Books published by Nolimit Media Press, including The JavaScript Blueprint.">',
              '<link rel="canonical" href="https://nolimitmedia.ca/books">',
          ]);
      ?>

      <!-- ══ PAGE HERO ══════════════════════════════════════════════ -->
      <section class="nlm-page-hero" style="padding-top: calc(var(--nlm-header-h) + 50px);">
          <div class="nlm-page-hero-content container">
              <span class="nlm-label" style="color:rgba(255,255,255,.7);">Nolimit Media Press</span>
              <h1>Our Books</h1>
              <p>Clear, practical books for people who want to really understand their craft.</p>
              <div class="nlm-breadcrumb">
                  <a href="<?= $base ?>">Home</a>
                  <span>/</span>
                  <span style="color:#fff;">Books</span>
              </div>
          </div>
      </section>

      <!-- ══ THE BOOKS ══════════════════════════════════════════════ -->
      <section class="nlm-section">
          <div class="container">
              <div class="row g-5">
                  <?php foreach ($books as $slug => $book): ?>
                      <div class="col-md-6 col-lg-4 text-center">
                          <a href="<?= $base ?>books/<?= htmlspecialchars($slug) ?>">
                              <img src="<?= $base . htmlspecialchars($book['cover']) ?>"
                                   alt="<?= htmlspecialchars($book['title']) ?> book cover"
                                   style="width:100%; max-width:260px; border-radius:6px; box-shadow:0 10px 30px rgba(0,0,0,.25);">
                          </a>
                          <h3 class="nlm-heading" style="font-size:1.4rem; margin-top:1.2rem;">
                              <?= htmlspecialchars($book['title']) ?>
                          </h3>
                          <p style="color:var(--nlm-text);"><?= htmlspecialchars($book['subtitle']) ?></p>
                          <a href="<?= $base ?>books/<?= htmlspecialchars($slug) ?>" class="nlm-btn nlm-btn-red">About the book</a>
                      </div>
                  <?php endforeach; ?>
              </div>
          </div>
      </section>

      <?php
      }
  }