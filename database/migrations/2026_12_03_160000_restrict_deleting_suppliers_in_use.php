<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deleting a supplier used to delete its books and purchase invoices too
 * (cascade) and blank the supplier on its payments. Now the database refuses
 * to delete a supplier that still has books, purchase invoices or payments.
 */
return new class extends Migration
{
    /** table => what happened on delete before this migration */
    private const LINKS = [
        'books' => 'cascade',
        'purchase_invoices' => 'cascade',
        'account_statements' => 'set null',
    ];

    public function up(): void
    {
        foreach (array_keys(self::LINKS) as $table) {
            $this->relink($table, fn ($foreign) => $foreign->restrictOnDelete());
        }
    }

    public function down(): void
    {
        foreach (self::LINKS as $table => $onDelete) {
            $this->relink($table, fn ($foreign) => $onDelete === 'cascade' ? $foreign->cascadeOnDelete() : $foreign->nullOnDelete());
        }
    }

    private function relink(string $table, callable $onDelete): void
    {
        Schema::table($table, function (Blueprint $t) {
            $t->dropForeign(['supplier_id']);
        });

        Schema::table($table, function (Blueprint $t) use ($onDelete) {
            $onDelete($t->foreign('supplier_id')->references('id')->on('suppliers'));
        });
    }
};
