<?php

namespace App\Reports;

use App\Models\Currency;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sales for a period in one currency, grouped by client, book, publisher,
 * subject, grade level or month.
 *
 *  gross     = quantity × unit price
 *  net sales = line net value after the item discount and the invoice's general
 *              discount (spread over its lines), so net sales add up to the
 *              invoice totals
 *  discounts = gross − net sales
 */
class SalesSummary extends TabularReport
{
    public const GROUPS = ['client', 'book', 'publisher', 'category', 'level', 'month'];

    /** @var list<object{code: ?string, label: string, invoices: int, quantity: int, gross: float, net: float}> */
    public readonly array $lines;

    public readonly int $invoiceCount;

    public function __construct(
        public readonly Carbon $from,
        public readonly Carbon $to,
        public readonly Currency $currency,
        public readonly string $groupBy,
    ) {
        $this->lines = $this->buildLines();
        $this->invoiceCount = (int) $this->baseQuery()->distinct()->count('invoices.id');
    }

    public static function groupOptions(): array
    {
        return [
            'client' => __('Client'),
            'book' => __('Book'),
            'publisher' => __('Publisher'),
            'category' => __('Category'),
            'level' => __('Level'),
            'month' => __('Month'),
        ];
    }

    public function title(): string
    {
        return __('Sales Report');
    }

    public function meta(): array
    {
        return [
            __('Period From') => $this->from->format('d/m/Y'),
            __('Period To') => $this->to->format('d/m/Y'),
            __('Currency') => $this->currency->code,
            __('Grouped By') => self::groupOptions()[$this->groupBy],
        ];
    }

    private function hasCode(): bool
    {
        return in_array($this->groupBy, ['client', 'book', 'publisher'], true);
    }

    public function columns(): array
    {
        $code = match ($this->groupBy) {
            'book' => __('ISBN'),
            default => __('ID'),
        };

        return array_values(array_filter([
            $this->hasCode() ? ['label' => $code, 'type' => 'text'] : null,
            ['label' => self::groupOptions()[$this->groupBy], 'type' => 'text'],
            ['label' => __('Invoices'), 'type' => 'number'],
            ['label' => __('Quantity'), 'type' => 'number'],
            ['label' => __('Gross Sales'), 'type' => 'money'],
            ['label' => __('Discounts'), 'type' => 'money'],
            ['label' => __('Net Sales'), 'type' => 'money'],
            ['label' => __('Share'), 'type' => 'percent'],
        ]));
    }

    public function rows(): array
    {
        $totalNet = array_sum(array_column($this->lines, 'net'));

        return array_map(fn ($line) => ['cells' => [
            ...($this->hasCode() ? [$line->code] : []),
            $line->label,
            $line->invoices,
            $line->quantity,
            $line->gross,
            round($line->gross - $line->net, 2),
            $line->net,
            $totalNet > 0 ? $line->net / $totalNet * 100 : 0,
        ]], $this->lines);
    }

    public function totals(): ?array
    {
        $gross = array_sum(array_column($this->lines, 'gross'));
        $net = array_sum(array_column($this->lines, 'net'));

        return [
            ...($this->hasCode() ? [__('Total')] : []),
            $this->hasCode() ? '' : __('Total'),
            $this->invoiceCount, // distinct invoices; one invoice can appear in several groups
            array_sum(array_column($this->lines, 'quantity')),
            $gross,
            round($gross - $net, 2),
            $net,
            $net > 0 ? 100 : 0,
        ];
    }

    public function emptyMessage(): string
    {
        return __('No sales in this currency during the selected period.');
    }

    public function filename(): string
    {
        return "sales-by-{$this->groupBy}-{$this->from->toDateString()}-to-{$this->to->toDateString()}";
    }

    public function currencyCode(): ?string
    {
        return $this->currency->code;
    }

    private function baseQuery(): Builder
    {
        return DB::table('invoice_items')
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->join('books', 'books.id', '=', 'invoice_items.book_id')
            ->where('books.currency_id', $this->currency->id)
            ->whereDate('invoices.date', '>=', $this->from->toDateString())
            ->whereDate('invoices.date', '<=', $this->to->toDateString());
    }

    private function buildLines(): array
    {
        $query = $this->baseQuery();

        [$key, $label, $code] = match ($this->groupBy) {
            'client' => ['invoices.client_id', 'clients.name', 'invoices.client_id'],
            'book' => ['books.id', 'books.name', 'books.isbn'],
            'publisher' => ['books.publisher_id', 'publishers.name', 'books.publisher_id'],
            'category' => ['books.book_category_id', 'book_categories.name', 'book_categories.description'],
            'level' => ['books.book_level_id', 'book_levels.name', 'book_levels.description'],
            'month' => [$month = $this->monthExpression(), $month, null],
        };

        if ($this->groupBy === 'client') {
            $query->join('clients', 'clients.id', '=', 'invoices.client_id');
        }
        if ($this->groupBy === 'level') {
            $query->leftJoin('book_levels', 'book_levels.id', '=', 'books.book_level_id');
        }
        if ($this->groupBy === 'category') {
            $query->leftJoin('book_categories', 'book_categories.id', '=', 'books.book_category_id');
        }
        if ($this->groupBy === 'publisher') {
            $query->leftJoin('publishers', 'publishers.id', '=', 'books.publisher_id');
        }

        $rows = $query
            ->selectRaw("{$key} AS group_key, {$label} AS group_label".($code ? ", {$code} AS group_code" : ''))
            ->selectRaw('COUNT(DISTINCT invoices.id) AS invoices')
            ->selectRaw('SUM(invoice_items.quantity) AS quantity')
            ->selectRaw('SUM(invoice_items.quantity * invoice_items.unit_price) AS gross')
            ->selectRaw('SUM(invoice_items.net_value * (1 - invoices.general_discount / 100.0)) AS net')
            ->groupByRaw(implode(', ', array_unique(array_filter([$key, $label, $code]))))
            ->get();

        $lines = $rows->map(fn ($row) => (object) [
            'key' => $row->group_key,
            'code' => $this->hasCode() && isset($row->group_code) ? (string) $row->group_code : null,
            // Levels and categories: Arabic description in Arabic (kept in group_code), otherwise the English name.
            'label' => in_array($this->groupBy, ['level', 'category'], true) && app()->getLocale() === 'ar' && filled($row->group_code ?? null)
                ? (string) $row->group_code
                : $this->labelFor($row->group_label),
            'invoices' => (int) $row->invoices,
            'quantity' => (int) $row->quantity,
            'gross' => round((float) $row->gross, 2),
            'net' => round((float) $row->net, 2),
        ]);

        $lines = $this->groupBy === 'month' ? $lines->sortBy('key') : $lines->sortByDesc('net');

        return $lines->values()->all();
    }

    private function labelFor(?string $value): string
    {
        return match ($this->groupBy) {
            'month' => Carbon::createFromFormat('Y-m-d', $value.'-01')->translatedFormat('F Y'),
            default => $value ?? '-',
        };
    }

    /** "YYYY-MM" of the invoice date, for MySQL or SQLite. */
    private function monthExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', invoices.date)"
            : "DATE_FORMAT(invoices.date, '%Y-%m')";
    }
}
