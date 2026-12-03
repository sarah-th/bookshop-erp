<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Book levels move from a PHP enum (books.level text column) to their own
 * table, so they can be managed from the admin panel.
 *
 *  - creates book_levels with the levels from "بيانات المجموعة الثانية.xls"
 *    (الكود = id without leading zeros, الاسم = name, الوصف = description)
 *  - adds books.book_level_id and copies every existing value across
 *  - drops the old books.level text column
 */
return new class extends Migration
{
    /** id (الكود) => [name, description] — from the spreadsheet. */
    private const DEFAULTS = [
        1 => ['K G', 'رياض الاطفال'],
        2 => ['PRIMARY', 'ابتدائى'],
        3 => ['PREP', 'اعدادى'],
        4 => ['SECONDARY', 'ثانوى'],
        5 => ['I G C S  E', 'الثانوية الدولية'],
        6 => ['ADULT COURSES', 'تعليم اللغة'],
        7 => ['COLLEGE BOOKS', 'كتب جامعية'],
        8 => ['SUMMER COURSE', 'كورسات اضافية'],
        9 => ['AMERICAN DIPLOME', 'الدبلومة الاميريكية'],
    ];

    /**
     * Old enum value => new level id (Egyptian stages: primary = grades 1–6,
     * prep = 7–9, secondary = 10–12). Anything else gets a level of its own.
     */
    private const LEGACY = [
        'kg' => 1, 'play' => 1,
        'primary' => 2, 'grade_1' => 2, 'grade_2' => 2, 'grade_3' => 2,
        'grade_4' => 2, 'grade_5' => 2, 'grade_6' => 2,
        'prep' => 3, 'grade_7' => 3, 'grade_8' => 3, 'grade_9' => 3,
        'grade_10' => 4, 'grade_11' => 4, 'grade_12' => 4,
    ];

    public function up(): void
    {
        Schema::create('book_levels', function (Blueprint $table) {
            $table->id();                               // الكود: 1 = K G, 2 = PRIMARY, …
            $table->string('name');                     // الاسم (English), e.g. "PRIMARY"
            $table->string('description')->nullable();  // الوصف (Arabic), e.g. "ابتدائى"
            $table->timestamps();
        });

        // Explicit ids so they match the sheet's codes; later levels continue from 10.
        foreach (self::DEFAULTS as $id => [$name, $description]) {
            $this->insertLevel($name, $description, $id);
        }

        Schema::table('books', function (Blueprint $t) {
            $t->foreignId('book_level_id')->nullable()->after('level')
                ->constrained('book_levels')->restrictOnDelete();
        });

        DB::table('books')->whereNotNull('level')->distinct()->pluck('level')
            ->each(fn (string $old) => DB::table('books')->where('level', $old)
                ->update(['book_level_id' => $this->levelIdFor($old)]));

        Schema::table('books', function (Blueprint $t) {
            $t->dropColumn('level');
        });

        // Every book had a level before, so it stays required.
        Schema::table('books', function (Blueprint $t) {
            $t->dropForeign(['book_level_id']);
        });
        Schema::table('books', function (Blueprint $t) {
            $t->unsignedBigInteger('book_level_id')->nullable(false)->change();
            $t->foreign('book_level_id')->references('id')->on('book_levels')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Back to a text value: a slug of the level name (e.g. "PRIMARY" → "primary").
        $oldValues = DB::table('book_levels')->pluck('name', 'id')
            ->map(fn (string $name) => Str::snake(Str::lower(preg_replace('/\s+/', ' ', trim($name)))));

        Schema::table('books', function (Blueprint $t) {
            $t->string('level')->nullable()->after('publisher_id');
        });

        foreach ($oldValues as $id => $value) {
            DB::table('books')->where('book_level_id', $id)->update(['level' => $value]);
        }

        Schema::table('books', function (Blueprint $t) {
            $t->dropForeign(['book_level_id']);
            $t->dropColumn('book_level_id');
        });

        Schema::dropIfExists('book_levels');
    }

    /** The level an old enum value maps to, creating one for values without a match. */
    private function levelIdFor(string $old): int
    {
        if (isset(self::LEGACY[$old])) {
            return self::LEGACY[$old];
        }

        // Match an existing level by name, ignoring case, spaces and underscores
        // ("i_g_c_s_e" and "k_g" match "I G C S  E" and "K G").
        $squash = fn (string $value) => Str::lower(preg_replace('/[\s_]+/', '', $value));
        $existing = DB::table('book_levels')->get(['id', 'name'])
            ->first(fn ($level) => $squash($level->name) === $squash($old));

        return $existing->id ?? $this->insertLevel(Str::upper(Str::headline($old)), null);
    }

    private function insertLevel(string $name, ?string $description, ?int $id = null): int
    {
        return DB::table('book_levels')->insertGetId(array_filter([
            'id' => $id,
            'name' => $name,
            'description' => $description,
            'created_at' => now(),
            'updated_at' => now(),
        ], fn ($value) => $value !== null));
    }
};
