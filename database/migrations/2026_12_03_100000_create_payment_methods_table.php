<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Payment methods move from a PHP enum (a text column on each table) to their
 * own table, so they can be managed from the admin panel.
 *
 *  - creates payment_methods with the methods from "بيانات طرق التعامل المالى.xls";
 *    the sheet's code (الكود) is the id without leading zeros ("01" → 1)
 *  - adds payment_method_id to suppliers, clients and account_statements
 *  - copies every existing value across (old values without a match become new methods)
 *  - drops the old payment_method text columns
 */
return new class extends Migration
{
    /** id (الكود) => [English name, Arabic name, grace period in days] — from the spreadsheet. */
    private const DEFAULTS = [
        1 => ['Cash', 'الدفع نقدا', 0],
        2 => ['Credit Card', 'كارت ائتمان', 55],
        3 => ['Credit', 'دفع آجل', 90],
        4 => ['Consignments', 'امانات', 0],
    ];

    /** Old enum value => new method id. Other old values get a new method. */
    private const LEGACY = [
        'cash' => 1,
        'credit' => 3,
    ];

    /** Names for the old enum values that have no method in the spreadsheet. */
    private const LEGACY_NAMES = [
        'bank_transfer' => ['Bank Transfer', 'تحويل بنكي'],
        'cheque' => ['Cheque', 'شيك'],
    ];

    /** table => is the payment method required? */
    private const TABLES = [
        'suppliers' => false,
        'clients' => false,
        'account_statements' => true,
    ];

    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();                                       // الكود: 1 = Cash, 2 = Credit Card, …
            $table->string('name');                             // English name
            $table->string('name_ar')->nullable();              // Arabic name
            $table->unsignedInteger('grace_days')->default(0);  // المهلة بالايام
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Explicit ids so they match the sheet's codes; later methods continue from 5.
        foreach (self::DEFAULTS as $id => [$name, $nameAr, $graceDays]) {
            $this->insertMethod($name, $nameAr, $graceDays, $id);
        }

        foreach (self::TABLES as $table => $required) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('payment_method_id')->nullable()->after('payment_method')
                    ->constrained('payment_methods')->restrictOnDelete();
            });

            DB::table($table)->whereNotNull('payment_method')->distinct()->pluck('payment_method')
                ->each(function (string $old) use ($table) {
                    DB::table($table)->where('payment_method', $old)
                        ->update(['payment_method_id' => $this->methodIdFor($old)]);
                });

            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('payment_method');
            });

            if ($required) {
                Schema::table($table, function (Blueprint $t) {
                    $t->dropForeign(['payment_method_id']);
                });
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('payment_method_id')->nullable(false)->change();
                    $t->foreign('payment_method_id')->references('id')->on('payment_methods')->restrictOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        // Back to the old text values: the legacy value where there was one, otherwise a slug of the name.
        $oldValues = DB::table('payment_methods')->pluck('name', 'id')
            ->map(fn (string $name, int $id) => array_search($id, self::LEGACY, true) ?: Str::snake($name));

        foreach (self::TABLES as $table => $required) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $column = $t->string('payment_method')->nullable()->after('id');
                if ($table !== 'account_statements') {
                    $column->default('cash');
                }
            });

            foreach ($oldValues as $id => $value) {
                DB::table($table)->where('payment_method_id', $id)->update(['payment_method' => $value]);
            }

            Schema::table($table, function (Blueprint $t) {
                $t->dropForeign(['payment_method_id']);
                $t->dropColumn('payment_method_id');
            });
        }

        Schema::dropIfExists('payment_methods');
    }

    /** The method an old enum value maps to, creating one for values without a match. */
    private function methodIdFor(string $old): int
    {
        if (isset(self::LEGACY[$old])) {
            return self::LEGACY[$old];
        }

        [$name, $nameAr] = self::LEGACY_NAMES[$old] ?? [Str::headline($old), null];

        return DB::table('payment_methods')->where('name', $name)->value('id')
            ?? $this->insertMethod($name, $nameAr, 0);
    }

    private function insertMethod(string $name, ?string $nameAr, int $graceDays, ?int $id = null): int
    {
        return DB::table('payment_methods')->insertGetId(array_filter([
            'id' => $id,
            'name' => $name,
            'name_ar' => $nameAr,
            'grace_days' => $graceDays,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], fn ($value) => $value !== null));
    }
};
