<?php

  namespace Dorguzen\Controllers;

  use Dorguzen\Core\DGZ_View;
  use Dorguzen\Core\DGZ_Controller;
  use Dorguzen\Services\BookCatalogue;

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
  }