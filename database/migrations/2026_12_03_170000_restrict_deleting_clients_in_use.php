<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Deleting a client used to delete its invoices and quotations too (cascade)
 * and blank the client on its payments. Now the database refuses to delete a
 * client that still has invoices, quotations or payments.
 */
return new class extends Migration
{
    /** table => what happened on delete before this migration */
    private const LINKS = [
        'invoices' => 'cascade',
        'quotations' => 'cascade',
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
            $t->dropForeign(['client_id']);
        });

        Schema::table($table, function (Blueprint $t) use ($onDelete) {
            $onDelete($t->foreign('client_id')->references('id')->on('clients'));
        });
    }
};
