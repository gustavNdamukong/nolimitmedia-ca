<?php

use Dorguzen\Core\Database\Migrations\Migration;
use Dorguzen\Core\Database\Migrations\Blueprint;

return new class extends Migration {

    public function up(): void
    {
        // schema changes
        $sql = $this->schema->create('book_claims', function (Blueprint $table) {

            // define your table here e.g.
            $table->id('book_claim_id');
            $table->string('book_claim_email', 190);
            $table->string('book_claim_book', 30);                     // which book, e.g. 'jsbp'
            $table->string('book_claim_order_number', 19);             // 123-1234567-1234567
            $table->string('book_claim_token', 64)->unique();          // secret part of the download link
            $table->timestamp('book_claim_expires_at');                // link stops working after this
            $table->unsignedInteger('book_claim_downloads')->default(0);
            $table->string('book_claim_ip', 45)->nullable();           // for spotting abuse
            $table->timestamp('created_at')->useCurrent();

        });

        $this->addStatement($sql);

        // One claim per order number PER BOOK: the same Amazon order
        // may contain two different books, so the pair must be unique.
        $this->addStatement(
            'CREATE UNIQUE INDEX book_claims_book_order_unique
            ON book_claims (book_claim_book, book_claim_order_number)'
        );
    }

    public function down(): void
    {
        // rollback
        $sql = $this->schema->dropIfExists('book_claims');
        $this->addStatement($sql);
    }
};