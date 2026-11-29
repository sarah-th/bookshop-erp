<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\Rand;
use App\Enums\PaymentMethod;
use App\Enums\StatementType;
use App\Models\AccountStatement;
use App\Models\Invoice;
use App\Models\PurchaseInvoice;
use Database\Seeders\Concerns\BuildsDocuments;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Client receipts against sales invoices and payments to suppliers against
 * purchase invoices. Most are paid in full, some partially, some still open,
 * so balance / aging reports have something to show.
 */
class AccountStatementSeeder extends Seeder
{
    use BuildsDocuments;

    public function run(): void
    {
        $payments = [];

        Invoice::with(['client', 'items.book'])->get()->each(function (Invoice $invoice) use (&$payments) {
            foreach ($this->plan($invoice->total, $invoice->date) as [$date, $amount]) {
                $payments[] = $this->payment(StatementType::CLIENT, $invoice->client->payment_method, $date, $amount, $invoice->items->first()?->book?->currency_id) + [
                    'client_id' => $invoice->client_id,
                    'notes' => "Payment for {$invoice->invoice_number}",
                ];
            }
        });

        PurchaseInvoice::with(['supplier', 'items.book'])->get()->each(function (PurchaseInvoice $invoice) use (&$payments) {
            foreach ($this->plan($invoice->total, $invoice->date) as [$date, $amount]) {
                $payments[] = $this->payment(StatementType::SUPPLIER, $invoice->supplier->payment_method, $date, $amount, $invoice->items->first()?->book?->currency_id) + [
                    'supplier_id' => $invoice->supplier_id,
                    'notes' => "Payment for {$invoice->invoice_number}",
                ];
            }
        });

        usort($payments, fn ($a, $b) => $a['date'] <=> $b['date']);

        foreach ($payments as $payment) {
            AccountStatement::forceCreate($payment + ['created_at' => $payment['date'], 'updated_at' => $payment['date']]);
        }
    }

    /** @return array<int, array{0: Carbon, 1: float}> */
    private function plan(float|string $total, Carbon $invoiceDate): array
    {
        $total = (float) $total;
        $today = now()->startOfDay();
        $recent = $invoiceDate->diffInDays($today) < 20;

        $roll = Rand::int(1, 100);
        $share = match (true) {
            $recent && $roll <= 50 => 0,                              // too recent, not paid yet
            ! $recent && $roll <= 10 => 0,                            // overdue / unpaid
            $roll <= 75 => 1,                                         // paid in full
            default => Rand::float(0.3, 0.8),              // partially paid
        };

        $amount = round($total * $share, 2);
        if ($amount <= 0) {
            return [];
        }

        $first = $invoiceDate->copy()->addDays(Rand::int(0, 30))->min($today);

        // Split larger payments into two instalments sometimes.
        if ($amount > 1000 && Rand::chance(35)) {
            $firstPart = round($amount * Rand::float(0.4, 0.6), 2);
            $second = $first->copy()->addDays(Rand::int(15, 45))->min($today);

            return [[$first, $firstPart], [$second, round($amount - $firstPart, 2)]];
        }

        return [[$first, $amount]];
    }

    private function payment(StatementType $type, ?PaymentMethod $preferred, Carbon $date, float $amount, ?int $currencyId): array
    {
        $method = $preferred && Rand::chance(70)
            ? $preferred
            : Rand::pick(PaymentMethod::cases());

        return [
            'type' => $type,
            'date' => $date,
            'amount' => $amount,
            'currency_id' => $currencyId,
            'payment_method' => $method,
            'reference' => match ($method) {
                PaymentMethod::CHEQUE => 'CHQ-'.Rand::digits(6),
                PaymentMethod::BANK_TRANSFER => 'TRX-'.Rand::letters(2).Rand::digits(8),
                default => null,
            },
        ];
    }
}
