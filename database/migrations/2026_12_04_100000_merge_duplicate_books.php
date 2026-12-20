<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Merges books that were imported twice: their ISBNs (كود الصنف) are the same
 * once dashes and spaces are removed, e.g. "978-1-107-61138-2" and "9781107611382"
 * (listed in database/data/books-possible-duplicates.txt). One record is kept:
 *
 *  - the copy whose ISBN is plain digits (or, if neither is, the one with fewer
 *    dashes/spaces) — its name, cost and links win
 *  - blanks on the kept copy are filled from the other one: a cost of 0 and a
 *    missing supplier / publisher / level / category
 *  - quotation, invoice and purchase-invoice lines on the removed copy are moved
 *    to the kept one (deleting a book would otherwise delete those lines), and its
 *    stock is added to the kept copy's
 *  - the removed copy is then deleted
 *
 * This can't be undone automatically (the removed records are gone); restore a
 * backup if needed.
 */
return new class extends Migration
{
    private const LINES = ['quotation_items', 'invoice_items', 'purchase_invoice_items'];

    private const LINKS = ['supplier_id', 'publisher_id', 'book_level_id', 'book_category_id'];

    public function up(): void
    {
        $normalize = fn (string $isbn) => strtoupper(preg_replace('/[\s\-]+/', '', $isbn));
        $separators = fn (string $isbn) => preg_match_all('/[\s\-]/', $isbn);

        $groups = DB::table('books')->orderBy('id')->get()
            ->groupBy(fn ($book) => $normalize($book->isbn))
            ->filter(fn ($group) => $group->count() > 1);

        DB::transaction(function () use ($groups, $separators) {
            foreach ($groups as $group) {
                $sorted = $group->sortBy([
                    fn ($a, $b) => $separators($a->isbn) <=> $separators($b->isbn),
                    fn ($a, $b) => $a->id <=> $b->id,
                ])->values();

                $keep = $sorted->first();
                $changes = [];

                foreach ($sorted->slice(1) as $extra) {
                    // Fill blanks on the kept copy from the extra one.
                    if ((float) ($changes['cost'] ?? $keep->cost) == 0 && (float) $extra->cost > 0) {
                        $changes['cost'] = $extra->cost;
                    }
                    foreach (self::LINKS as $link) {
                        if (($changes[$link] ?? $keep->{$link}) === null && $extra->{$link} !== null) {
                            $changes[$link] = $extra->{$link};
                        }
                    }

                    $changes['current_quantity'] = ($changes['current_quantity'] ?? $keep->current_quantity) + $extra->current_quantity;
                    foreach (['last_purchase', 'last_sell'] as $date) {
                        $changes[$date] = max($changes[$date] ?? $keep->{$date}, $extra->{$date});
                    }

                    // Move document lines to the kept copy, then remove the extra one.
                    foreach (self::LINES as $table) {
                        DB::table($table)->where('book_id', $extra->id)->update(['book_id' => $keep->id]);
                    }
                    DB::table('books')->where('id', $extra->id)->delete();

                    echo "  Kept {$keep->isbn} \"{$keep->name}\", removed {$extra->isbn} \"{$extra->name}\".\n";
                }

                DB::table('books')->where('id', $keep->id)->update($changes + ['updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        // Merged records can't be split again; restore a database backup if needed.
    }
};
