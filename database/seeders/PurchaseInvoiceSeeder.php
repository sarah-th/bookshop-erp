<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\Rand;
use App\Models\Book;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use Database\Seeders\Concerns\BuildsDocuments;
use Illuminate\Database\Seeder;

class PurchaseInvoiceSeeder extends Seeder
{
    use BuildsDocuments;

    private const RESTOCK_INVOICES = 45;

    public function run(): void
    {
        $start = $this->periodStart();
        $planned = [];

        // 1. Opening stock: every seeded book is bought once in the first month.
        // Imported books that have a cost (a few have 0 in the sheet).
        $priced = fn ($q) => $q->where('cost', '>', 0);

        foreach (Supplier::with(['books' => $priced])->get() as $supplier) {
            foreach ($supplier->books->groupBy('currency_id') as $books) {
                foreach ($books->chunk(8) as $chunk) {
                    $planned[] = [
                        'supplier' => $supplier,
                        'date' => $this->randomDateBetween($start, $start->copy()->addDays(25)),
                        'lines' => $chunk->map(fn (Book $book) => [
                            'book' => $book,
                            'quantity' => Rand::int(60, 200),
                        ])->values()->all(),
                    ];
                }
            }
        }

        // 2. Restocks spread over the rest of the year.
        $suppliers = Supplier::whereHas('books', $priced)->with(['books' => $priced])->get();
        for ($i = 0; $i < self::RESTOCK_INVOICES; $i++) {
            $supplier = $suppliers->random();
            $books = $supplier->books->groupBy('currency_id')->random();

            $planned[] = [
                'supplier' => $supplier,
                'date' => $this->randomDateBetween($start->copy()->addDays(30), now()->subDays(2)),
                'lines' => $books->random(min($books->count(), Rand::int(2, 6)))
                    ->map(fn (Book $book) => [
                        'book' => $book,
                        'quantity' => Rand::int(20, 150),
                    ])->values()->all(),
            ];
        }

        // Create in date order so invoice numbers follow the dates.
        usort($planned, fn ($a, $b) => $a['date'] <=> $b['date']);

        foreach ($planned as $plan) {
            $this->createInvoice($plan);
        }
    }

    private function createInvoice(array $plan): void
    {
        $date = $plan['date'];

        $totals = $this->calculateTotals(
            array_map(fn ($line) => [
                'book_id' => $line['book']->id,
                'quantity' => $line['quantity'],
                'unit_price' => (float) $line['book']->cost,
                'discount' => $this->itemDiscount(),
            ], $plan['lines']),
            $this->generalDiscount(),
        );

        $dueDays = Rand::pick([null, 30, 60, 90]);

        $invoice = PurchaseInvoice::forceCreate([
            'invoice_number' => PurchaseInvoice::generateNumber(),
            'supplier_id' => $plan['supplier']->id,
            'date' => $date,
            'due_date' => $dueDays ? $date->copy()->addDays($dueDays) : null,
            'subtotal' => $totals['subtotal'],
            'general_discount' => $totals['general_discount'],
            'general_discount_amount' => $totals['general_discount_amount'],
            'total' => $totals['total'],
            'notes' => Rand::chance(25) ? Rand::pick(['Opening stock', 'Urgent restock', 'Back-to-school order', 'Partial shipment']) : null,
            'created_at' => $date,
            'updated_at' => $date,
        ]);

        foreach ($totals['items'] as $item) {
            $invoice->items()->forceCreate($item + ['created_at' => $date, 'updated_at' => $date]);
        }

        foreach ($plan['lines'] as $line) {
            Book::whereKey($line['book']->id)->increment('current_quantity', $line['quantity'], [
                'last_purchase' => $date->toDateString(),
            ]);
        }
    }
}
