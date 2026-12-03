<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Imports the publishers from "بيانات المجموعة الاولى.xls".
 *
 *  - adds the sheet's description column (الوصف) to publishers
 *    (the sheet's sales tax column, ضريبة المبيعات, is not imported)
 *  - inserts every publisher with id = the sheet's code (الكود) without leading
 *    zeros ("005" → 5); the sheet skips some codes, so those ids are unused
 *  - a publisher that already exists with the same name (ignoring case and
 *    spaces) is updated in place and keeps its id, so its books stay linked
 *
 * Names are as in the sheet, with extra spaces trimmed (" O U P" → "O U P") and
 * a stray Arabic vowel mark removed from "EDUGATE School Publishers".
 */
return new class extends Migration
{
    /** id (الكود) => [name (الاسم), description (الوصف)] */
    private const PUBLISHERS = [
        1 => ['O U P', 'I B C'],
        2 => ['Macmillan', 'A B C'],
        4 => ['Bloom Press', 'Arabia'],
        5 => ['CAMBRIDGE Press', 'نهضة مصر لنشر والطباعة'],
        6 => ['FOLENS', 'المكتبة الدولية لغات'],
        7 => ['ALEX BOOK CENTER', null],
        8 => ['RICHMOND', 'المكتبة الدولية للغات'],
        9 => ['MILESTONE', 'I B C'],
        10 => ['LONGMAN', 'ابو الهول للنشر'],
        11 => ['HIENMANN', null],
        12 => ['EXPRESS', 'شركة يوتوبيا مصر'],
        13 => ['PENBUIEN', 'شركة ابو الهول'],
        14 => ['SAFEER', 'المصرية الدولية لنشر والتوزيع'],
        15 => ['M & M', 'كايرو بوك سنتر'],
        16 => ['JOHN MURRAY', 'المكتبة الدولي للغات'],
        17 => ['GEDDESS & CROSSET', 'المكتبة الدولية للغات'],
        18 => ['NEW Horizon', 'مصر 2000'],
        19 => ['Bestseller', 'المكتبة الدولية للغات'],
        21 => ['AL- ROWAD', 'A B C'],
        22 => ['LEADERS', 'LEADERS'],
        23 => ['AJ ARNOLD', null],
        24 => ['E L T HOUSE', null],
        25 => ['BLACK CAT', 'I B C'],
        26 => ['Compass Publishing', 'LEADERS'],
        27 => ['HODDER EDUCATION', null],
        28 => ['MARSHALL CAVENDISH', 'Infintiy'],
        29 => ['E I P D', 'المصرية الدولية'],
        30 => ['Alexandria', 'Publishing'],
        31 => ['Infinity', 'Publications'],
        32 => ['CENTURY', 'Reading Comprehension'],
        33 => ['FOCUS', 'FOCUS Publish'],
        34 => ['E L I', null],
        35 => ['YORK PRESS', null],
        36 => ['Dar AL- Manhal', 'COMPUTER'],
        37 => ['CENGAGE Learning', null],
        38 => ['PEARSON', null],
        39 => ['PREISS MURPHY', 'Alex Book Center'],
        40 => ['Sawlatia', null],
        41 => ['Dar Almostakbl', null],
        43 => ['Smart Book Center', null],
        44 => ['SWING Education', null],
        45 => ['Dar Al Moustafa', 'publishing'],
        46 => ['Prime Press', null],
        47 => ['Black Cat', null],
        48 => ['Diamond Press', null],
        49 => ['Lotus', null],
        50 => ['SAYEGH', null],
        51 => ['دار نهضة مصر', null],
        52 => ['البشاير', null],
        53 => ['EDUGATE School Publishers', null],
        54 => ['دار الربوع العربية للنشر والتوزيع', null],
        55 => ['EVERGREEN', null],
        56 => ['Dar Al farouk', null],
        57 => ['HAMILTON HOUSE', null],
        58 => ['Values Publications', null],
        59 => ['Garnet', null],
        60 => ['3D Computer Center', null],
        61 => ['E d u house Publishing', null],
        62 => ['E- LEARNIG', null],
        63 => ['USBORNE ENGLISH READERS', null],
        64 => ['LIBERTY', null],
        65 => ['A T S', null],
        66 => ['Dar Misr 2000', null],
        67 => ['Royal Publishing', null],
        68 => ['Vishv Books', null],
    ];

    public function up(): void
    {
        Schema::table('publishers', function (Blueprint $table) {
            $table->string('description')->nullable()->after('name'); // الوصف
        });

        $squash = fn (string $value) => Str::lower(preg_replace('/[\s_\-]+/u', '', $value));
        $existing = DB::table('publishers')->get(['id', 'name']);
        $claimed = []; // existing publishers already matched to a sheet row (each matches once)

        foreach (self::PUBLISHERS as $id => [$name, $description]) {
            $values = ['name' => $name, 'description' => $description, 'updated_at' => now()];

            // Same id and name first, then exact name, then name ignoring case/spaces. The sheet has
            // both "BLACK CAT" (25) and "Black Cat" (47), so loose matching alone would merge them.
            $free = $existing->reject(fn ($p) => isset($claimed[$p->id]));
            $match = $free->first(fn ($p) => $p->id === $id && $squash($p->name) === $squash($name))
                ?? $free->first(fn ($p) => $p->name === $name)
                ?? $free->first(fn ($p) => $squash($p->name) === $squash($name));

            if ($match) {
                $claimed[$match->id] = true;
                DB::table('publishers')->where('id', $match->id)->update($values);

                continue;
            }

            if (DB::table('publishers')->where('id', $id)->exists()) {
                // The id is taken by a different publisher already in this database: keep both,
                // the sheet's publisher gets the next free id.
                DB::table('publishers')->insert($values + ['created_at' => now()]);
                echo "  Publisher {$id} \"{$name}\": id already used, added with a new id.\n";

                continue;
            }

            DB::table('publishers')->insert($values + ['id' => $id, 'created_at' => now()]);
        }
    }

    public function down(): void
    {
        // Imported publishers stay (books may refer to them); only the added column is removed.
        Schema::table('publishers', function (Blueprint $table) {
            $table->dropColumn('description');
        });
    }
};
