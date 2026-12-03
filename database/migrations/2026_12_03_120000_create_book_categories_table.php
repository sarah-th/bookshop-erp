<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Book categories move from a PHP enum (books.category text column) to their
 * own table, so they can be managed from the admin panel.
 *
 *  - creates book_categories with the categories from "بيانات المجموعة الثالثة.xls"
 *    (الكود = id without leading zeros, الاسم = name, الوصف = description).
 *    The sheet skips codes 006 and 010, so those ids are unused.
 *  - adds books.book_category_id and copies every existing value across
 *  - drops the old books.category text column
 */
return new class extends Migration
{
    /** id (الكود) => [name, description] — from the spreadsheet. */
    private const DEFAULTS = [
        1 => ['COURSE BOOK', 'منهج دراسى'],
        2 => ['GRAMMAR', 'قواعد اللغة الانجليزية'],
        3 => ['SUPPLEMENTARY', 'كتب مساعده'],
        4 => ['DICTIONARIES', 'قواميس'],
        5 => ['READERS', 'قصص'],
        7 => ['COURSE BOOK RADERS', 'قصص تابعه منهج دراسى'],
        8 => ['TEACHERS BOOK', 'كتب المدرسين'],
        9 => ['FLASH CARDS & POSTERS', 'وسائل ايضاح'],
        11 => ['READING SKILLS', 'القراه'],
        12 => ['WRITING SKILLS', 'الكتابة'],
        13 => ['LISTENING SKILLS', 'السمع'],
        14 => ['SPEAKING SKILLS', 'النطق'],
        15 => ['Mathematics', 'حساب'],
        16 => ['SCIENCE', 'علوم'],
        17 => ['CD -  ROM', 'وساوئط متعددة'],
        18 => ['COMPUTER', null],
        19 => ['Handwriting', null],
    ];

    /** Old enum value (a school subject) => category id, where the sheet has a match. */
    private const LEGACY = [
        'math' => 15,
        'science' => 16, 'physics' => 16, 'chemistry' => 16, 'biology' => 16,
        'computer' => 18,
    ];

    /** Old enum values without a match become categories with these names (Arabic from the old labels). */
    private const LEGACY_NAMES = [
        'arabic' => ['ARABIC', 'لغة عربية'],
        'english' => ['ENGLISH', 'لغة إنجليزية'],
        'social_studies' => ['SOCIAL STUDIES', 'دراسات اجتماعية'],
        'religion' => ['RELIGION', 'تربية دينية'],
        'art' => ['ART', 'تربية فنية'],
        'french' => ['FRENCH', 'لغة فرنسية'],
        'geography' => ['GEOGRAPHY', 'جغرافيا'],
        'history' => ['HISTORY', 'تاريخ'],
        'other' => ['OTHER', 'أخرى'],
    ];

    public function up(): void
    {
        Schema::create('book_categories', function (Blueprint $table) {
            $table->id();                               // الكود: 1 = COURSE BOOK, 2 = GRAMMAR, …
            $table->string('name');                     // الاسم (English), e.g. "GRAMMAR"
            $table->string('description')->nullable();  // الوصف (Arabic), e.g. "قواعد اللغة الانجليزية"
            $table->timestamps();
        });

        // Explicit ids so they match the sheet's codes; later categories continue from 20.
        foreach (self::DEFAULTS as $id => [$name, $description]) {
            $this->insertCategory($name, $description, $id);
        }

        Schema::table('books', function (Blueprint $t) {
            $t->foreignId('book_category_id')->nullable()->after('category')
                ->constrained('book_categories')->restrictOnDelete();
        });

        DB::table('books')->whereNotNull('category')->distinct()->pluck('category')
            ->each(fn (string $old) => DB::table('books')->where('category', $old)
                ->update(['book_category_id' => $this->categoryIdFor($old)]));

        Schema::table('books', function (Blueprint $t) {
            $t->dropColumn('category');
        });

        // Every book had a category before, so it stays required.
        Schema::table('books', function (Blueprint $t) {
            $t->dropForeign(['book_category_id']);
        });
        Schema::table('books', function (Blueprint $t) {
            $t->unsignedBigInteger('book_category_id')->nullable(false)->change();
            $t->foreign('book_category_id')->references('id')->on('book_categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Back to a text value: the old subject where there was one, otherwise a slug of the name.
        $legacyById = array_flip(array_reverse(self::LEGACY, true)); // first subject per id: math, science, computer
        $oldValues = DB::table('book_categories')->pluck('name', 'id')
            ->map(fn (string $name, int $id) => $legacyById[$id] ?? Str::snake(Str::lower(preg_replace('/\s+/', ' ', trim($name)))));

        Schema::table('books', function (Blueprint $t) {
            $t->string('category')->nullable()->after('publisher_id');
        });

        foreach ($oldValues as $id => $value) {
            DB::table('books')->where('book_category_id', $id)->update(['category' => $value]);
        }

        Schema::table('books', function (Blueprint $t) {
            $t->dropForeign(['book_category_id']);
            $t->dropColumn('book_category_id');
        });

        Schema::dropIfExists('book_categories');
    }

    /** The category an old enum value maps to, creating one for values without a match. */
    private function categoryIdFor(string $old): int
    {
        if (isset(self::LEGACY[$old])) {
            return self::LEGACY[$old];
        }

        [$name, $description] = self::LEGACY_NAMES[$old] ?? [Str::upper(Str::headline($old)), null];

        // Match an existing category by name, ignoring case, spaces and underscores.
        $squash = fn (string $value) => Str::lower(preg_replace('/[\s_]+/', '', $value));
        $existing = DB::table('book_categories')->get(['id', 'name'])
            ->first(fn ($category) => in_array($squash($category->name), [$squash($old), $squash($name)], true));

        return $existing->id ?? $this->insertCategory($name, $description);
    }

    private function insertCategory(string $name, ?string $description, ?int $id = null): int
    {
        return DB::table('book_categories')->insertGetId(array_filter([
            'id' => $id,
            'name' => $name,
            'description' => $description,
            'created_at' => now(),
            'updated_at' => now(),
        ], fn ($value) => $value !== null));
    }
};
