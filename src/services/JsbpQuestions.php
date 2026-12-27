<?php

  namespace Dorguzen\Services;

  /**
   * JsbpQuestions
   *
   * The questions used on nolimitmedia.ca/books/jsbp to check that a visitor
   * has the printed copy of The JavaScript Blueprint.
   * Each question is: "What are the first three words on page N?"
   *
   * IMPORTANT: these answers match the printed book of 27 Dec 2026 (803 pages).
   * If the book is ever rebuilt and pages move, re-run
   * javascriptUKPL/bookbuild/tools/claimQuestions.mjs and update this list.
   */
  class JsbpQuestions
  {
      // page number => the first three words on that page
      private const QUESTIONS = [
          153 => 'The fix is',
          171 => 'The backslash tells',
          184 => 'The left side',
          212 => 'The only way',
          223 => 'The spaces are',
          253 => 'So do not',
          268 => 'It works in',
          301 => 'Notice the difference',
          334 => 'The three fixes',
          358 => 'The cost is',
          407 => 'Use innerText if',
          439 => 'In the first',
          471 => 'Now with canvas',
          475 => 'The x coordinate',
          550 => 'The managing of',
          622 => 'Only the checked',
          636 => 'If it seems',
          687 => 'The try block',
          726 => 'This is where',
          777 => 'With delegation they',
      ];

      /**
       * Picks one page number at random, for the question shown on the form.
       */
      public static function randomPage(): int
      {
          return array_rand(self::QUESTIONS);
      }

      /**
       * Checks the visitor's answer for the given page.
       * Capitals, punctuation and extra spaces do not matter.
       */
      public static function isCorrect(int $page, string $answer): bool
      {
          if (!isset(self::QUESTIONS[$page])) {
              return false;
          }

          return self::normalise($answer) === self::normalise(self::QUESTIONS[$page]);
      }

      /**
       * "  With, delegation THEY. " becomes "with delegation they"
       */
      private static function normalise(string $text): string
      {
          $text = strtolower($text);
          $text = preg_replace('/[^a-z0-9 ]/', ' ', $text);   // punctuation becomes a space
          $text = preg_replace('/\s+/', ' ', $text);          // many spaces become one

          return trim($text);
      }
  }