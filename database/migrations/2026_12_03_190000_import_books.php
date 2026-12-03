<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Imports the books from "بيانات الأصناف.xls" (converted to database/data/books.json).
 *
 *  - isbn = كود الصنف, exactly as written in the sheet (some have dashes or spaces)
 *  - supplier / publisher / level / category = المورد الرئيسى / المجموعة الاولى /
 *    الثانية / الثالثة, each code without leading zeros (= the ids imported earlier)
 *  - cost = التكلفة الاساسية; the two selling-price columns are not imported
 *  - currency: the sheet has none, so books get EGP (created if missing)
 *  - current quantity and the last purchase/sale dates are empty in the sheet,
 *    so new books start at 0 / empty
 *  - not imported: توقف التعامل به, الكود لدى المورد, حد الطلب
 *  - the sheet's 48 completely empty rows were skipped
 *
 * Some books in the sheet have no supplier, publisher, level or category, so
 * those links become optional (deleting a linked record is still blocked).
 * A book whose ISBN already exists is updated (name, links, cost) and keeps its
 * stock and currency. Codes that don't exist (category 006) are left empty.
 */
return new class extends Migration
{
    /** books column => table it links to */
    private const LINKS = [
        'supplier_id' => 'suppliers',
        'publisher_id' => 'publishers',
        'book_level_id' => 'book_levels',
        'book_category_id' => 'book_categories',
    ];

    public function up(): void
    {
        foreach (self::LINKS as $column => $table) {
            Schema::table('books', function (Blueprint $t) use ($column) {
                $t->dropForeign([$column]);
            });
            Schema::table('books', function (Blueprint $t) use ($column, $table) {
                $t->unsignedBigInteger($column)->nullable()->change();
                $t->foreign($column)->references('id')->on($table)->restrictOnDelete();
            });
        }

        $egp = DB::table('currencies')->where('code', 'EGP')->value('id')
            ?? DB::table('currencies')->insertGetId(['name' => 'Egyptian Pound', 'code' => 'EGP', 'created_at' => now(), 'updated_at' => now()]);

        $valid = collect(self::LINKS)->map(fn ($table) => DB::table($table)->pluck('id')->flip());
        $existing = DB::table('books')->pluck('id', 'isbn');
        $data = json_decode(file_get_contents(database_path('data/books.json')), true, flags: JSON_THROW_ON_ERROR);

        $new = [];
        $updated = 0;
        $missing = array_fill_keys(array_keys(self::LINKS), 0);

        foreach ($data['books'] as [$isbn, $name, $supplierId, $publisherId, $levelId, $categoryId, $cost]) {
            $links = [];
            foreach (['supplier_id' => $supplierId, 'publisher_id' => $publisherId, 'book_level_id' => $levelId, 'book_category_id' => $categoryId] as $column => $id) {
                $links[$column] = $id !== null && isset($valid[$column][$id]) ? $id : null;
                if ($links[$column] === null) {
                    $missing[$column]++;
                }
            }

            $values = ['name' => $name !== '' ? $name : $isbn, 'cost' => $cost, 'updated_at' => now()] + $links;

            if (isset($existing[$isbn])) {
                DB::table('books')->where('id', $existing[$isbn])->update($values);
                $updated++;
            } else {
                $new[] = $values + ['isbn' => $isbn, 'currency_id' => $egp, 'current_quantity' => 0, 'created_at' => now()];
            }
        }

        foreach (array_chunk($new, 200) as $chunk) {
            DB::table('books')->insert($chunk);
        }

        echo '  Books: '.count($new).' added, '.$updated.' updated. Without supplier: '.$missing['supplier_id']
            .', publisher: '.$missing['publisher_id'].', level: '.$missing['book_level_id'].', category: '.$missing['book_category_id'].".\n";
    }

    public function down(): void
    {
        // Imported books stay (invoices may refer to them), and the links stay optional
        // (some imported books have none); there is nothing to undo safely.
    }
};
