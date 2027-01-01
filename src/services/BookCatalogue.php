<?php

  namespace Dorguzen\Services;

  /**
   * BookCatalogue
   *
   * Every book Nolimit Media Press publishes, in one place.
   * To add a new book: add an entry below, give it its own questions class
   * (like JsbpQuestions), and put its cover in assets/images/books/.
   * The array key (e.g. 'jsbp') is the book's address: /books/jsbp
   */
  class BookCatalogue
  {
      private const BOOKS = [
          'jsbp' => [
              'title'     => 'The JavaScript Blueprint',
              'subtitle'  => 'Master the Core, No Frameworks',
              'author'    => 'Gustav Ndamukong',
              'cover'     => 'assets/images/books/jsbp-cover.jpg',
              'pages'     => 803,
              'headline'  => 'Unravel the Mysteries of JavaScript',
              'about'     => [            // one string per paragraph
                  'JavaScript is widely misunderstood. Many find it hard to learn, not because it is (far from it), but because they judge it by other languages.
  JavaScript is unique: made to run in the browser, with a chaotic early history of code that behaved differently in every browser. Today it is mature and fully
  evolved, and there has never been a better time to learn it.',
                  'Whether you\'re writing your first line of code or have been shipping it for years, this book takes you from zero to pro in core JavaScript,
  with no frameworks: variables, functions and data types, then OOP and the prototype system few developers truly master, design patterns that work in any
  language, regular expressions, the DOM, events, forms, image uploads, storage, files, XML and XPath, AJAX, promises, APIs, WebSockets, error handling and
  testing.',
                  'It doesn\'t just tell you; it shows you. You\'ll build an image editor that makes you a master of the HTML canvas, a to-do list that remembers
  its data, animations with collision detection, and a cookie-consent banner.',
                  'Written to read easily, it gives you what professionals take years to gather: not just one language\'s features, but the fundamentals of
  programming itself. All you need is basic HTML and CSS. These skills are in high demand: in web development, they\'ll feel like superpowers.',
              ],
              'amazonUrl' => 'https://www.amazon.com/dp/1065928904',  // paperback (live 01/01/2027); switch to amazon.ca once it shows there
              'questions' => JsbpQuestions::class,
              'files'     => [            // the digital edition, kept in a private folder (step 7)
                  'pdf'  => 'TheJavaScriptBlueprint.pdf',
                  'epub' => 'TheJavaScriptBlueprint.epub',
              ],
          ],
      ];

      /**
       * All the books, for the /books page.
       */
      public static function all(): array
      {
          return self::BOOKS;
      }

      /**
       * One book by its address (e.g. 'jsbp'), or null if there is no such book.
       */
      public static function find(string $slug): ?array
      {
          return self::BOOKS[$slug] ?? null;
      }
  }