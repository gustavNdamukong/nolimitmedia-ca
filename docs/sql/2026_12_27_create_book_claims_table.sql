-- Go-live script for the JSBP claim page (27 Dec 2026).
-- The live site (GoDaddy) has no terminal for `php dgz migrate`, so paste this into
-- phpMyAdmin → the live database → SQL tab → Go.
-- It creates exactly what migration 2026_12_27_154814_create_book_claims_table.php creates
-- locally, and records that migration as done so the two databases stay in step.
-- Safe to run twice: IF NOT EXISTS, and the INSERT only adds the row if it is missing.

CREATE TABLE IF NOT EXISTS `book_claims` (
  `book_claim_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `book_claim_email` varchar(190) DEFAULT NULL,
  `book_claim_book` varchar(30) DEFAULT NULL,
  `book_claim_order_number` varchar(19) DEFAULT NULL,
  `book_claim_token` varchar(64) DEFAULT NULL,
  `book_claim_expires_at` datetime DEFAULT NULL,
  `book_claim_downloads` int(10) unsigned DEFAULT '0',
  `book_claim_ip` varchar(45) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`book_claim_id`),
  UNIQUE KEY `book_claim_token` (`book_claim_token`),
  UNIQUE KEY `book_claims_book_order_unique` (`book_claim_book`,`book_claim_order_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `dgz_migrations` (`migration`, `batch`)
SELECT '2026_12_27_154814_create_book_claims_table.php', next_batch
FROM (SELECT COALESCE(MAX(`batch`), 0) + 1 AS next_batch FROM `dgz_migrations`) AS b
WHERE NOT EXISTS (
  SELECT 1 FROM `dgz_migrations` WHERE `migration` = '2026_12_27_154814_create_book_claims_table.php'
);
