<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\Rand;
use App\Enums\QuotationStatus;
use App\Models\Book;
use App\Models\Client;
use App\Models\Currency;
use App\Models\Quotation;
use Database\Seeders\Concerns\BuildsDocuments;
use Illuminate\Database\Seeder;

class QuotationSeeder extends Seeder
{
    use BuildsDocuments;

    private const QUOTATIONS = 60;

    public function run(): void
    {
        $clients = Client::all();
        $booksByCurrency = Book::whereNotNull('currency_id')->where('cost', '>', 0)->whereNotNull('supplier_id')->get()->groupBy('currency_id');
        $egpId = Currency::where('code', 'EGP')->value('id');

        $dates = collect(range(1, self::QUOTATIONS))
            ->map(fn () => $this->randomDateBetween($this->periodStart()->addDays(20), now()->subDay()))
            ->sort()
            ->values();

        foreach ($dates as $date) {
            $currencyId = Rand::chance(70) && $booksByCurrency->has($egpId)
                ? $egpId
                : $booksByCurrency->keys()->random();
            $books = $booksByCurrency[$currencyId];

            $totals = $this->calculateTotals(
                $books->random(min($books->count(), Rand::int(2, 7)))
                    ->map(fn (Book $book) => [
                        'book_id' => $book->id,
                        'quantity' => Rand::int(5, 40),
                        'unit_price' => $this->salePrice((float) $book->cost),
                        'discount' => $this->itemDiscount(),
                    ])->values()->all(),
                $this->generalDiscount(),
            );

            $quotation = Quotation::forceCreate([
                'quotation_number' => Quotation::generateNumber(),
                'client_id' => $clients->random()->id,
                'date' => $date,
                'valid_until' => $date->copy()->addDays(30),
                'subtotal' => $totals['subtotal'],
                'general_discount' => $totals['general_discount'],
                'general_discount_amount' => $totals['general_discount_amount'],
                'total' => $totals['total'],
                'notes' => Rand::chance(20) ? Rand::pick(['Prices valid for 30 days', 'Delivery within one week', 'Includes delivery to school']) : null,
                'status' => $this->status($date->diffInDays(now())),
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            foreach ($totals['items'] as $item) {
                $quotation->items()->forceCreate($item + ['created_at' => $date, 'updated_at' => $date]);
            }
        }
    }

    /** Recent quotations are mostly still open; older ones are mostly decided. */
    private function status(float $ageInDays): QuotationStatus
    {
        if ($ageInDays < 21) {
            return Rand::pick([QuotationStatus::DRAFT, QuotationStatus::SENT, QuotationStatus::SENT, QuotationStatus::APPROVED]);
        }

        return Rand::pick([
            QuotationStatus::APPROVED, QuotationStatus::APPROVED, QuotationStatus::APPROVED,
            QuotationStatus::REJECTED, QuotationStatus::SENT, QuotationStatus::DRAFT,
        ]);
    }
}
