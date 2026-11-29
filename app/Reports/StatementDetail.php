<?php

namespace App\Reports;

use App\Enums\PaymentMethod;
use App\Models\Currency;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Detailed statement (كشف حساب تفصيلي) for one supplier or client: the opening
 * balance, then every invoice and payment in the period in date order, with a
 * running balance. Invoices raise the balance, payments lower it.
 */
class StatementDetail extends TabularReport
{
    public readonly float $opening;

    /** @var list<array{date: Carbon, description: string, reference: string, document: ?float, payment: ?float, balance: float}> */
    public readonly array $entries;

    public function __construct(
        public readonly PartyKind $kind,
        public readonly Model $party,
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly Currency $currency,
    ) {
        $key = $kind->key();
        $from = $from->toDateString();
        $to = $to->toDateString();

        $documents = $kind->documents($currency)->where($key, $party->id);
        $payments = $kind->payments($currency)->where($key, $party->id);

        $this->opening = round(
            (float) (clone $documents)->whereDate('date', '<', $from)->sum('total')
            - (float) (clone $payments)->whereDate('date', '<', $from)->sum('amount'),
            2
        );

        $movements = collect()
            ->concat((clone $documents)->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
                ->get(['id', 'invoice_number', 'date', 'total'])
                ->map(fn ($invoice) => [
                    'date' => Carbon::parse($invoice->date),
                    'order' => 0, // invoices before payments on the same day
                    'id' => $invoice->id,
                    'description' => $kind->label('document'),
                    'reference' => $invoice->invoice_number,
                    'document' => (float) $invoice->total,
                    'payment' => null,
                ]))
            ->concat((clone $payments)->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
                ->get(['id', 'date', 'amount', 'payment_method', 'reference', 'notes'])
                ->map(fn ($payment) => [
                    'date' => Carbon::parse($payment->date),
                    'order' => 1,
                    'id' => $payment->id,
                    'description' => __('Payment').($payment->payment_method instanceof PaymentMethod ? ' – '.$payment->payment_method->getLabel() : ''),
                    'reference' => $payment->reference ?: ($payment->notes ?: ''),
                    'document' => null,
                    'payment' => (float) $payment->amount,
                ]))
            ->sortBy([['date', 'asc'], ['order', 'asc'], ['id', 'asc']])
            ->values();

        $balance = $this->opening;
        $this->entries = $movements->map(function (array $movement) use (&$balance) {
            $balance = round($balance + ($movement['document'] ?? 0) - ($movement['payment'] ?? 0), 2);

            return $movement + ['balance' => $balance];
        })->all();
    }

    public function closing(): float
    {
        return empty($this->entries) ? $this->opening : $this->entries[array_key_last($this->entries)]['balance'];
    }

    public function title(): string
    {
        return $this->kind->label('detail_title');
    }

    public function meta(): array
    {
        return [
            $this->kind->label('party') => "{$this->party->name} (#{$this->party->id})",
            __('Period From') => $this->from->format('d/m/Y'),
            __('Period To') => $this->to->format('d/m/Y'),
            __('Currency') => $this->currency->code,
        ];
    }

    public function columns(): array
    {
        return [
            ['label' => __('Date'), 'type' => 'date'],
            ['label' => __('Description'), 'type' => 'text'],
            ['label' => __('Reference'), 'type' => 'text'],
            ['label' => $this->kind->label('documents'), 'type' => 'money'],
            ['label' => $this->kind->label('payments'), 'type' => 'money'],
            ['label' => __('Balance'), 'type' => 'money'],
        ];
    }

    public function rows(): array
    {
        $rows = [[
            'cells' => [$this->from, __('Opening Balance'), '', null, null, $this->opening],
            'emphasis' => true,
        ]];

        foreach ($this->entries as $entry) {
            $rows[] = ['cells' => [
                $entry['date'], $entry['description'], $entry['reference'], $entry['document'], $entry['payment'], $entry['balance'],
            ]];
        }

        return $rows;
    }

    public function totals(): ?array
    {
        return [
            __('Closing Balance'), '', '',
            array_sum(array_column($this->entries, 'document')),
            array_sum(array_column($this->entries, 'payment')),
            $this->closing(),
        ];
    }

    public function emptyMessage(): string
    {
        return __('No transactions in this period.');
    }

    public function filename(): string
    {
        return "{$this->kind->value}-{$this->party->id}-statement-{$this->from->toDateString()}-to-{$this->to->toDateString()}";
    }

    public function currencyCode(): ?string
    {
        return $this->currency->code;
    }
}
