<?php
  /**
   * Email view: the download links for a book's free digital edition.
   *
   * Variables (injected via extract()):
   *   string $bookTitle      e.g. "The JavaScript Blueprint"
   *   string $pdfUrl         full link to the PDF download
   *   string $epubUrl        full link to the EPUB download
   *   int    $days           how many days the links work
   *   int    $maxDownloads   how many downloads are allowed in total
   *   string $accentColour   site accent colour (from the email layout)
   */
  $p      = 'margin:0 0 16px;font-family:Helvetica,Arial,sans-serif;font-size:15px;color:#333333;line-height:1.7;';
  $button = 'display:inline-block;margin:0 8px 12px 0;padding:12px 22px;border-radius:6px;'
          . 'background:' . htmlspecialchars($accentColour) . ';color:#ffffff;text-decoration:none;'
          . 'font-family:Helvetica,Arial,sans-serif;font-size:15px;font-weight:bold;';
  ?>

  <p style="<?= $p ?>">Hello,</p>

  <p style="<?= $p ?>">
      Thank you for buying <strong><?= htmlspecialchars($bookTitle) ?></strong>.
      Here is your free digital edition:
  </p>

  <p style="margin:0 0 16px;">
      <a href="<?= htmlspecialchars($pdfUrl) ?>" style="<?= $button ?>">Download the PDF</a>
      <a href="<?= htmlspecialchars($epubUrl) ?>" style="<?= $button ?>">Download the EPUB</a>
  </p>

  <p style="<?= $p ?>">
      The PDF reads well on a computer or tablet. The EPUB is for e-readers and
      reading apps such as Apple Books, Kobo and Google Play Books.
  </p>

  <p style="<?= $p ?>">
      These links work for <strong><?= (int) $days ?> days</strong>, for up to
      <strong><?= (int) $maxDownloads ?> downloads</strong> in total, so save the files somewhere safe.
      Your copy is for your own use, so please do not share it.
  </p>

  <p style="margin:0;font-family:Helvetica,Arial,sans-serif;font-size:15px;color:#333333;line-height:1.7;">
      Happy coding!
  </p>