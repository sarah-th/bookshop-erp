<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deleting a book used to delete its lines on quotations, invoices and purchase
 * invoices too (cascade), leaving those documents' totals wrong. Now the database
 * refuses to delete a book that is still on any of them (order request lines
 * already refuse). The Books screen shows a "Book in use" message first.
 */
return new class extends Migration
{
    private const TABLES = ['quotation_items', 'invoice_items', 'purchase_invoice_items'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            $this->relink($table, fn ($foreign) => $foreign->restrictOnDelete());
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            $this->relink($table, fn ($foreign) => $foreign->cascadeOnDelete());
        }
    }

    private function relink(string $table, callable $onDelete): void
    {
        Schema::table($table, function (Blueprint $t) {
            $t->dropForeign(['book_id']);
        });

        Schema::table($table, function (Blueprint $t) use ($onDelete) {
            $onDelete($t->foreign('book_id')->references('id')->on('books'));
        });
    }
};
