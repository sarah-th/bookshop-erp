<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every book and every payment must have a currency: the reports group money by
 * currency, so a row without one silently drops out of every report.
 *
 * Also switches the foreign keys from "set null on delete" to "restrict", so a
 * currency that is still in use can no longer be deleted (which used to blank
 * the currency on all its books and payments).
 */
return new class extends Migration
{
    private const TABLES = ['books', 'account_statements'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            $missing = DB::table($table)->whereNull('currency_id')->count();

            if ($missing > 0) {
                throw new RuntimeException(
                    "{$missing} row(s) in [{$table}] have no currency. Set currency_id on them, then run the migration again."
                );
            }
        }

        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropForeign(['currency_id']);
            });

            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('currency_id')->nullable(false)->change();
                $table->foreign('currency_id')->references('id')->on('currencies')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropForeign(['currency_id']);
            });

            Schema::table($table, function (Blueprint $table) {
                $table->unsignedBigInteger('currency_id')->nullable()->change();
                $table->foreign('currency_id')->references('id')->on('currencies')->nullOnDelete();
            });
        }
    }
};
