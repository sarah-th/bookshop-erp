<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\Rand;
use App\Enums\QuotationStatus;
use App\Models\Book;
use App\Models\Client;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Quotation;
use Database\Seeders\Concerns\BuildsDocuments;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Sales invoices, created in date order. A book is only sold when enough of it
 * had been purchased by that date, so stock never goes negative at any point.
 */
class InvoiceSeeder extends Seeder
{
    use BuildsDocuments;

    private const DIRECT_INVOICES = 110;

    /** @var array<int, array<int, array{0:string, 1:int}>> book_id => [[date, qty], ...] */
    private array $purchases = [];

    /** @var array<int, int> book_id => quantity sold so far */
    private array $sold = [];

    public function run(): void
    {
        $this->loadPurchases();

        $planned = array_merge($this->planFromQuotations(), $this->planDirectSales());
        usort($planned, fn ($a, $b) => $a['date'] <=> $b['date']);

        $booksByCurrency = Book::whereNotNull('currency_id')->where('cost', '>', 0)->get()->groupBy('currency_id');
        $egpId = Currency::where('code', 'EGP')->value('id');

        foreach ($planned as $plan) {
            $lines = isset($plan['quotation'])
                ? $this->linesFromQuotation($plan['quotation'], $plan['date'])
                : $this->pickLines($booksByCurrency, $egpId, $plan['date']);

            if ($lines) {
                $this->createInvoice($plan, $lines);
            }
        }
    }

    private function loadPurchases(): void
    {
        PurchaseInvoiceItem::query()
            ->join('purchase_invoices', 'purchase_invoices.id', '=', 'purchase_invoice_items.purchase_invoice_id')
            ->get(['purchase_invoice_items.book_id', 'purchase_invoice_items.quantity', 'purchase_invoices.date'])
            ->each(function ($row) {
                $this->purchases[$row->book_id][] = [Carbon::parse($row->date)->toDateString(), (int) $row->quantity];
            });
    }

    private function available(int $bookId, Carbon $date): int
    {
        $day = $date->toDateString();
        $bought = 0;

        foreach ($this->purchases[$bookId] ?? [] as [$purchaseDate, $quantity]) {
            if ($purchaseDate <= $day) {
                $bought += $quantity;
            }
        }

        return $bought - ($this->sold[$bookId] ?? 0);
    }

    /** About 85% of approved quotations become invoices 1–14 days later. */
    private function planFromQuotations(): array
    {
        return Quotation::with('items')
            ->where('status', QuotationStatus::APPROVED)
            ->get()
            ->filter(fn () => Rand::chance(85))
            ->map(fn (Quotation $quotation) => [
                'quotation' => $quotation,
                'client_id' => $quotation->client_id,
                'date' => Carbon::parse($quotation->date)->addDays(Rand::int(1, 14))->min(now()->startOfDay()),
                'general_discount' => (float) $quotation->general_discount,
            ])
            ->values()
            ->all();
    }

    private function planDirectSales(): array
    {
        $clientIds = Client::pluck('id');
        $plans = [];

        for ($i = 0; $i < self::DIRECT_INVOICES; $i++) {
            $plans[] = [
                'client_id' => $clientIds->random(),
                'date' => $this->randomDateBetween($this->periodStart()->addDays(25), now()),
                'general_discount' => $this->generalDiscount(),
            ];
        }

        return $plans;
    }

    /** Converts a quotation only if every item is in stock on the invoice date. */
    private function linesFromQuotation(Quotation $quotation, Carbon $date): array
    {
        foreach ($quotation->items as $item) {
            if ($this->available($item->book_id, $date) < $item->quantity) {
                return [];
            }
        }

        return $quotation->items->map(fn ($item) => [
            'book_id' => $item->book_id,
            'quantity' => (int) $item->quantity,
            'unit_price' => (float) $item->unit_price,
            'discount' => (float) $item->discount,
        ])->all();
    }

    private function pickLines($booksByCurrency, ?int $egpId, Carbon $date): array
    {
        $currencyId = Rand::chance(70) && $booksByCurrency->has($egpId)
            ? $egpId
            : $booksByCurrency->keys()->random();

        $inStock = $booksByCurrency[$currencyId]->filter(fn (Book $book) => $this->available($book->id, $date) >= 5);

        if ($inStock->isEmpty()) {
            return [];
        }

        return $inStock->random(min($inStock->count(), Rand::int(1, 6)))
            ->map(fn (Book $book) => [
                'book_id' => $book->id,
                'quantity' => min(Rand::int(5, 50), $this->available($book->id, $date)),
                'unit_price' => $this->salePrice((float) $book->cost),
                'discount' => $this->itemDiscount(),
            ])->values()->all();
    }

    private function createInvoice(array $plan, array $lines): void
    {
        $date = $plan['date'];
        $quotation = $plan['quotation'] ?? null;
        $totals = $this->calculateTotals($lines, $plan['general_discount']);

        $invoice = Invoice::forceCreate([
            'invoice_number' => Invoice::generateNumber(),
            'quotation_id' => $quotation?->id,
            'client_id' => $plan['client_id'],
            'date' => $date,
            'subtotal' => $totals['subtotal'],
            'general_discount' => $totals['general_discount'],
            'general_discount_amount' => $totals['general_discount_amount'],
            'total' => $totals['total'],
            'notes' => $quotation ? "Created from quotation {$quotation->quotation_number}" : null,
            'created_at' => $date,
            'updated_at' => $date,
        ]);

        foreach ($totals['items'] as $item) {
            $invoice->items()->forceCreate($item + ['created_at' => $date, 'updated_at' => $date]);

            $this->sold[$item['book_id']] = ($this->sold[$item['book_id']] ?? 0) + $item['quantity'];

            Book::whereKey($item['book_id'])->decrement('current_quantity', $item['quantity'], [
                'last_sell' => $date->toDateString(),
            ]);
        }
    }
}
