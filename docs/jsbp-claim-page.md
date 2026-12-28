# JSBP claim page: nolimitmedia.ca/books/jsbp

*Started 27 Dec 2026. Gustav codes; Claude guides and keeps this document up to date. Every command and click path we use goes in the **Build log** at the bottom.*

## Why this page exists

Page 4 of the printed **The JavaScript Blueprint** says:

> If you bought the printed edition of this book, you can download the digital edition (PDF and EPUB) free of charge at **nolimitmedia.ca/books/jsbp**. You will be asked to confirm your purchase before the download starts.

So the page **must be live before the book goes on sale**. KDP prints every copy the same and Amazon shares no buyer details, so the check can't be watertight. It only needs to make sharing awkward.

## Decided (27 Dec 2026): two stages

**Stage 1, before launch.** The promise in the book, fully met:
1. The buyer answers **a random question from the book**, taken from pages beyond Amazon's "Look Inside" preview. Answers are one or two words and not case-sensitive.
2. The buyer gives their **email** and **Amazon order number** (format `123-1234567-1234567`).
3. **One claim per order number**, stored in the database.
4. We **email a download link** that **expires** (7 days, limited downloads). Emailing the link also proves the address is real.
5. The PDF and EPUB are stored **outside the public folders**, so the only way to get them is through a valid link.
6. Too many wrong answers from one visitor means a short wait (simple rate limit).

**Stage 2, after launch.** Stamp each buyer's name or email into their PDF and EPUB.

## The /books section (decided 27/12)

Nolimit Media will publish more books, so the section is built for many:
- **`/books`**: lists all the books.
- **`/books/{book}`** (e.g. `/books/jsbp`): the book's own page, with cover, write-up, "Buy on Amazon" link and a **large "Get your free digital edition" button**. This is the address printed on page 4.
- The claim form, check and downloads work for **any** book. A new book needs only its details, its questions and its files.
- **One claim per order number per book**: the same Amazon order can contain two different books.
- The buyer types the **three words** (proof they have the printed book) **and** their **order number** (their purchase reference, checked for format and used once per book; Amazon does not share order details, so it can't be checked with Amazon). Nothing is uploaded.

## How it fits together (Stage 1)

| Piece | What it does |
|---|---|
| Migration `create_book_claims_table` | One row per claim: email, **book**, order number (**unique per book**), token, expiry, download count, created time |
| Questions file `src/services/JsbpQuestions.php` | 20 questions: "What are the first three words on page N?" (approved 27/12). Capitals, punctuation and extra spaces are ignored |
| `GET /books/jsbp` | The page: short explanation, random question, email, order number, Submit |
| `POST /books/jsbp/claim` | Checks the CSRF token, answer, order-number format and duplicates; saves the claim; emails the link |
| `GET /books/jsbp/download/{token}/{format}` | Checks the token, expiry and download count, then sends the PDF or EPUB |
| Email | "Your digital edition of The JavaScript Blueprint", with the two download links |

## Build steps (Stage 1)

1. ✅ Create a git branch for this work
2. ✅ Migration: the `book_claims` table (redone for multiple books)
3. ✅ Questions file
4. ✅ Routes, controller and views: `/books` and `/books/{book}`
5. ✅ Claim form and handler (validate, save, limits)
6. ✅ Email with the download links
7. ✅ Download handler, with the files in a private folder
8. ✅ Test everything on local MAMP (right answer, wrong answer, duplicate order, expired link)
9. ⬜ Go live: FTP the files, create the table on live, delete the route cache, upload the PDF and EPUB, test with a real order number

## Files to upload with FileZilla (kept up to date)

| File | New or changed | Step |
|---|---|---|
| `src/models/BookClaim.php` | new | 2 |
| `database/migrations/2026_12_27_154814_create_book_claims_table.php` | new | 2 |
| `src/services/JsbpQuestions.php` | new | 3 |
| `src/services/BookCatalogue.php` | new | 4 |
| `src/controllers/BooksController.php` | new | 4 |
| `routes/web.php` | **changed** (2 lines after the VoiceWren block) | 4 |
| `views/books.php` | new | 4 |
| `views/book.php` | new | 4 |
| `assets/images/books/jsbp-cover.jpg` | new (new folder `assets/images/books/`) | 4 |
| `views/bookClaim.php` | new | 5 |
| `src/services/BookClaimService.php` | new | 5 |
| `views/emails/book-download-links.php` | new | 6 |
| `.gitignore` | changed (`storage/books/` added) | 7 (not needed on the server) |
| `storage/books/jsbp/TheJavaScriptBlueprint.pdf` and `.epub` | new, **private folder**, not in git | 7 |

**Server jobs at go-live (not files):**
1. Create the `book_claims` table on the live database (the live site has no terminal, so this is likely to be via phpMyAdmin; to be confirmed at step 9).
2. Delete `storage/cache/routes.php` on the server after uploading the new routes.
3. Upload the PDF and EPUB to the private folder.

## Build log

*(Commands and click paths, added as we do them.)*

**Step 1: branch** (27/12)
```
cd /Applications/MAMP/htdocs/nolimitmedia-ca
git checkout -b jsbp-claim-page
```
Result: `Switched to a new branch 'jsbp-claim-page'`. The work stays off `master` until it's tested.


**Step 2: model + migration** (27/12)
```
php dgz make:model BookClaim -m create_book_claims_table
```
Created `src/models/BookClaim.php` and `database/migrations/2026_12_27_154814_create_book_claims_table.php`.
- Migration columns: `book_claim_id`, `book_claim_email` (190), `book_claim_order_number` (19, **unique**), `book_claim_token` (64, **unique**), `book_claim_expires_at`, `book_claim_downloads` (default 0), `book_claim_ip` (45, nullable), `created_at` (default now).
- Model: added `protected $table = 'book_claims';` and `protected $id = 'book_claim_id';` (otherwise Dorguzen guesses the table name `bookClaim`).
```
php dgz migrate
```
Result: "Migrations completed successfully". Table checked locally: both UNIQUE keys present. **On live this table still has to be created** (step 9).

**Question style approved** (27/12): "What are the first three words on page N?". The 20 pages (150–790, beyond Look Inside) were found with `javascriptUKPL/bookbuild/tools/claimQuestions.mjs`: each starts with a new sentence (no code, heading or split word at the top). Pages 622 and 777 checked by eye. **If the book is ever rebuilt and pages move, re-run that tool and update the file.**

**Step 2 redone for multiple books** (27/12)
```
php dgz migrate:rollback
```
Before running it we checked: rollback (no options) undoes only the **last batch** (`MigrationRunner::runDown`), and batch 28 held only our migration. Output: "Rolling back: 2026_12_27_154814_create_book_claims_table.php … Rollback successfully done."
Then in the migration: added `book_claim_book` (30), removed `->unique()` from the order number, and after `$this->addStatement($sql);` added `CREATE UNIQUE INDEX book_claims_book_order_unique ON book_claims (book_claim_book, book_claim_order_number)` (works on MySQL and SQLite). `php dgz migrate` again.
Tested with dummy rows (then deleted): same order number for two books accepted; the same order twice for jsbp refused ("Duplicate entry").

**Step 3: questions file** (27/12): created `src/services/JsbpQuestions.php` (20 pages, `randomPage()`, `isCorrect()`, `normalise()`). Tested: "With, delegation THEY." on page 777 correct; "with delegation" wrong; unknown page wrong.

**Step 4: the /books pages** (27/12)
- `src/services/BookCatalogue.php`: every book in one array keyed by its address (`'jsbp'`): title, subtitle, author, cover, pages, headline, `about` paragraphs (the approved back-cover text), `amazonUrl` (empty until launch day), questions class, file names. `all()` and `find()`.
- `src/controllers/BooksController.php`: `index()` → view `books`; `show($slug)` → view `book`; an unknown book redirects to `/books`.
- `routes/web.php`: `$router->get('/books', 'BooksController@index')->name('books');` and `$router->get('/books/{book}', 'BooksController@show');`, then `rm storage/cache/routes.php`.
- Cover: made from the Kindle cover (562 × 900, 98 KB), then `mkdir -p assets/images/books` and `cp ~/Desktop/JSBP-claim-page/jsbp-cover.jpg assets/images/books/`.
- `views/books.php`: hero + one card per book. `views/book.php`: hero, cover + write-up, "Buy on Amazon" (or "Coming soon to Amazon" while `amazonUrl` is empty), and the "Bought the printed book?" panel with the big button to `/books/{book}/claim`.
- ⚠️ **Dorguzen quirk:** route placeholders only reach **untyped** controller parameters (`DGZ_Router` skips builtin-typed ones like `string $slug`, which silently get their default). Hence `show($slug = '')` + `$slug = (string) $slug;`. Logged as a framework to-do.
- Checked: `/books` 200, `/books/jsbp` 200, `/books/xyz` → 302 to `/books`.
- **On launch day:** paste the Amazon link into `amazonUrl` in `BookCatalogue.php` and upload that file.

**Step 5: claim form and handler** (27/12)
- Routes: `GET /books/{book}/claim` → `BooksController@claimForm`, `POST /books/{book}/claim` → `BooksController@claim` (then `rm storage/cache/routes.php`).
- `views/bookClaim.php`: question ("first three words on page N"), order number (browser pattern check), email; refills order and email after a failed try; `noindex`.
- `src/services/BookClaimService.php` checks in order: too many wrong answers (5 in 15 min, session) → order-number shape → email → answer → already claimed for this book → 3 claims per IP per day → save with a 64-character random token, link valid 7 days. Settings are constants at the top (`LINK_DAYS`, `MAX_DOWNLOADS`, …).
- **Why the page is signed and not kept in the session:** the local browser sends every request twice (see memory "browser double requests"), so loading the form picked two pages and the answer was checked against the unseen one. Now the page travels in a hidden field with an HMAC signature (`signQuestion()` / `verifiedPage()`, secret in the session). Tamper-proof, and immune to double loads, two tabs and Back.
- **A repeat of the same claim** (same book, order number and email) counts as success, not "already used" (double-click safe).
- **Clocks:** PHP writes UTC (`book_claim_expires_at`, checked by PHP), MySQL writes local time (`created_at`). The per-IP check therefore uses MySQL's own `NOW() - INTERVAL 1 DAY`.
- Tested: wrong answer → "Not yet…" with fields refilled; right answer → "Check your email", one row saved even though the browser posted twice.

**Step 6: the email** (27/12)
- `views/emails/book-download-links.php`: PDF and EPUB buttons in the accent colour, a line on which file is for what, the limits (from `LINK_DAYS` / `MAX_DOWNLOADS`). Inline styles, because email programs ignore stylesheets.
- `BooksController::claim()` sends it with `DGZ_Messenger::sendEmail(..., template: 'book-download-links')`, **not for a repeat claim**. Links: `getHomePage() . '/books/download/<token>/pdf'` (and `/epub`). `getHomePage()` gives localhost or nolimitmedia.ca by environment. If sending fails: the claim is kept and the visitor is asked to contact us.
- Separate PDF and EPUB addresses because Dorguzen passes only the **first** `{placeholder}` to a method.
- **Local email goes to Mailtrap** (`.env.local`: sandbox.smtp.mailtrap.io), not to real inboxes. Live uses mail.nolimitmedia.ca. Tested: email arrived in Mailtrap (order 222-2222222-2222222).

**Step 7: downloads** (27/12)
```
mkdir -p storage/books/jsbp
cp ~/UKPL/javascriptUKPL/build/TheJavaScriptBlueprint-print.pdf storage/books/jsbp/TheJavaScriptBlueprint.pdf
cp ~/UKPL/javascriptUKPL/build/TheJavaScriptBlueprint.epub storage/books/jsbp/
```
- `storage/` is refused by `.htaccess` (`RewriteRule ^(storage|vendor)(/|$) - [F,L]`): a direct link gives 403. Only our code can send the files.
- `.gitignore`: added `storage/books/`. ⚠️ The file had no final line break, so `echo >>` glued the text onto the last line (`!assets/images/gallery/.gitkeepstorage/books/`), which broke both rules. Fixed by hand into two lines. Lesson: check the last line before appending.
- `BookClaimService::useDownload($token)`: token shape (64 × 0-9a-f) → exists → not expired (PHP clock) → under `MAX_DOWNLOADS` → count +1.
- Routes: `/books/download/{token}/pdf` → `downloadPdf`, `/books/download/{token}/epub` → `downloadEpub` (then delete the route cache). Both call `sendBookFile()`: clears output buffers, sends `Content-Disposition: attachment`, `readfile()`, `exit` (so no layout is added to the file).

**Step 8: tests on local** (27/12)
- Wrong answer → "Not yet…", fields refilled. Right answer → "Check your email", one row (despite the browser's double post).
- Email in Mailtrap with both buttons. PDF downloads and opens; EPUB downloads complete (7,679,704 bytes, valid `application/epub+zip`). Count goes up by 1.
- Bad link (`zzz`), unknown 64-character token, expired link, used-up link (10): all turned away to /books with a message.
- Same order number, **different email** → "already been used".
- Same order number, **same email**: within 2 minutes = double-click (no second email); later = **email sent again** with the same links (a buyer who lost it); expired = "contact us". Tested: second email arrived.

**Step 9a: live table** (27/12): `docs/sql/2026_12_27_create_book_claims_table.sql` pasted into cPanel → phpMyAdmin → live database → SQL → Go. It creates `book_claims` exactly as the migration does and records the migration in `dgz_migrations`. Safe to run twice: tested twice on a throwaway database. (My first version added the migration row twice, because `MAX()` always returns a row even when `WHERE` filters everything out; fixed by selecting from a sub-query.) Result: live table created.

**Step 9b: FileZilla** (27/12): new folders `assets/images/books`, `storage/books/jsbp`. Upload the 13 new files (model, migration, 3 services, controller, 3 views, email view, cover, PDF, EPUB), then **`routes/web.php` last**. Not needed on the server: `docs/`, `.gitignore`.

**Step 9c–9d: live, and the email investigation** (27/12)
- Deleted `storage/cache/routes.php` on the server. Before that, `/books` worked only through Dorguzen's controller-name guessing, while `/books/jsbp` gave 404. After: all pages 200, and bad download links are turned away. `storage/` gives 403 on live too.
- **Live claim emails to Yahoo never arrive** (two attempts, inbox and spam checked). Findings:
  - cPanel **Track Delivery is useless on this GoDaddy plan**: it shows nothing, not even mail that was delivered.
  - Live `.env`: one active `MAIL_HOST=mail.nolimitmedia.ca:465`. No mailer errors in the `logs` table. No bounce in noreply@.
  - Roundcube noreply@ → Yahoo: arrives in the **inbox**. → Hotmail: does **not** arrive.
  - Contact form → admin@ (and the forwarded copy → Yahoo): arrives.
  - Claim to **admin@nolimitmedia.ca**: arrives. **So the site sends claim emails correctly; Yahoo silently drops this particular email** (content: download buttons, long token links), and Microsoft drops everything (no DKIM).
- DNS (GoDaddy, ns69/ns70.domaincontrol.com): **no MX record** (it existed in June; inbound still works through the A-record fallback); SPF `v=spf1 include:secureserver.net -all` does **not** list the server IP 160.153.133.221; **no DKIM**; DMARC `p=none` with reports to admin@ (Yahoo reports arrive there).
- Plan: (1) enable DKIM (GoDaddy hosting dashboard), restore MX, fix SPF; (2) re-test Yahoo and Hotmail; (3) if Yahoo still drops it: add a plain-text part and/or link to a download **page** on the site instead of straight to the files.
- **Correction, later the same evening:** authentication is fine. Yahoo's headers on a Roundcube test show **DKIM pass** (`d=nolimitmedia.ca; s=secureserver2`, a CNAME to GoDaddy), **SPF pass** (mail leaves through GoDaddy's relay, which `include:secureserver.net` covers), **DMARC pass**. GoDaddy scans outgoing mail with Cloudmark (`X-CMAE-*` headers).
- The claim email **forwarded from admin@ Roundcube to Yahoo arrives**, so the content isn't the cause.
- Pattern: **only the website → an outside address fails** (Yahoo ×2, Hotmail). Website → admin@ works; Roundcube/forwarder → Yahoo works. Hotmail also misses the Roundcube test, a separate Microsoft issue.
- The claim email's headers in admin@: received `from [160.153.133.221] (helo=nolimitmedia.ca) by sxb1plzcpnl505694.prod.sxb1.secureserver.net with esmtpsa (TLS1.3)`, authenticated, so the website reaches the real cPanel Exim. (The server's own hostname resolves to 92.205.168.204; the site and mail.nolimitmedia.ca are 160.153.133.221.) PHPMailer sends `Content-Type: text/html; charset=iso-8859-1` (the CharSet to-do).
- Without the Exim log we can't see what happens after acceptance → ask GoDaddy support to look up the messages.

**Launch workaround: a download page instead of the email** (28/12, Gustav's decision: option 3)
- After a successful claim the buyer is redirected to **`/books/download/<code>`** (`BooksController@downloadPage`, view `views/bookDownload.php`, `noindex, nofollow`): PDF and EPUB buttons, "works until <date>", "N more downloads", a bookmark tip, and "lost it? fill in the form again with the same order number and email" (a repeat claim returns the same code, so it leads back to the same page).
- `BookClaimService`: `checkDownload($token)` (checks without counting; returns id, book, expires, downloads left); `useDownload()` = check + count. New constant **`EMAIL_LINKS = false`**: set it to `true` to email the link again once email to outside addresses works (after the AWS move).
- Wording: book page "…and download it straight away"; form button "Get my digital edition"; the email field "so we can help you if anything goes wrong".
- Tested locally (curl): page 200 with both buttons, date, downloads left (9 → 8 after a PDF download); a bad code → /books.

**Upload for this change (FileZilla):** `src/services/BookClaimService.php`, `src/controllers/BooksController.php`, `views/bookDownload.php` (new), `views/book.php`, `views/bookClaim.php`, then **`routes/web.php` last**, then delete `storage/cache/routes.php` on the server.
