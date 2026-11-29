<?php

namespace App\Reports;

use App\Models\Currency;
use Illuminate\Support\Carbon;

/**
 * One line per supplier/client for a period, in one currency.
 *
 *  previous balance = invoices before "from" − payments before "from"
 *  documents        = invoices dated within the period
 *  payments         = payments within the period
 *  balance          = previous balance + documents − payments
 */
class StatementSummary extends TabularReport
{
    /** @var list<object{id:int, name:string, previous_balance:float, documents:float, payments:float, balance:float}> */
    public readonly array $lines;

    public function __construct(
        public readonly PartyKind $kind,
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly Currency $currency,
    ) {
        $this->lines = $this->buildLines();
    }

    public function title(): string
    {
        return $this->kind->label('summary_title');
    }

    public function meta(): array
    {
        return [
            __('Period From') => $this->from->format('d/m/Y'),
            __('Period To') => $this->to->format('d/m/Y'),
            __('Currency') => $this->currency->code,
            $this->kind->label('parties') => (string) count($this->lines),
        ];
    }

    public function columns(): array
    {
        return [
            ['label' => $this->kind->label('party_id'), 'type' => 'text'],
            ['label' => $this->kind->label('party_name'), 'type' => 'text'],
            ['label' => __('Previous Balance'), 'type' => 'money'],
            ['label' => $this->kind->label('documents'), 'type' => 'money'],
            ['label' => $this->kind->label('payments'), 'type' => 'money'],
            ['label' => $this->kind->label('balance'), 'type' => 'money'],
        ];
    }

    public function rows(): array
    {
        return array_map(fn ($line) => ['cells' => [
            $line->id, $line->name, $line->previous_balance, $line->documents, $line->payments, $line->balance,
        ]], $this->lines);
    }

    public function totals(): ?array
    {
        $sum = fn (string $field) => array_sum(array_column($this->lines, $field));

        return [__('Total'), '', $sum('previous_balance'), $sum('documents'), $sum('payments'), $sum('balance')];
    }

    public function emptyMessage(): string
    {
        return __('No transactions in this currency up to the selected date.');
    }

    public function filename(): string
    {
        return "{$this->kind->value}s-statement-summary-{$this->from->toDateString()}-to-{$this->to->toDateString()}";
    }

    public function currencyCode(): ?string
    {
        return $this->currency->code;
    }

    private function buildLines(): array
    {
        $from = $this->from->toDateString();
        $to = $this->to->toDateString();
        $key = $this->kind->key();

        $sums = fn ($query, string $amount) => $query
            ->whereDate('date', '<=', $to)
            ->selectRaw($key)
            ->selectRaw("SUM(CASE WHEN DATE(date) < ? THEN {$amount} ELSE 0 END) AS before_period", [$from])
            ->selectRaw("SUM(CASE WHEN DATE(date) >= ? THEN {$amount} ELSE 0 END) AS in_period", [$from])
            ->groupBy($key)
            ->get()
            ->keyBy($key);

        $documents = $sums($this->kind->documents($this->currency), 'total');
        $payments = $sums($this->kind->payments($this->currency), 'amount');

        return $this->kind->partyModel()::query()
            ->whereIn('id', $documents->keys()->merge($payments->keys())->unique())
            ->orderBy('id')
            ->get(['id', 'name'])
            ->map(function ($party) use ($documents, $payments) {
                $previous = (float) ($documents[$party->id]->before_period ?? 0) - (float) ($payments[$party->id]->before_period ?? 0);
                $inDocuments = (float) ($documents[$party->id]->in_period ?? 0);
                $inPayments = (float) ($payments[$party->id]->in_period ?? 0);

                return (object) [
                    'id' => $party->id,
                    'name' => $party->name,
                    'previous_balance' => round($previous, 2),
                    'documents' => round($inDocuments, 2),
                    'payments' => round($inPayments, 2),
                    'balance' => round($previous + $inDocuments - $inPayments, 2),
                ];
            })
            ->reject(fn ($line) => $line->previous_balance == 0 && $line->documents == 0 && $line->payments == 0)
            ->values()
            ->all();
    }
}
