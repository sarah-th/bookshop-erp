<?php

namespace App\Reports;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * A report that renders as one table. The same object feeds the on-screen page,
 * the print view and the Excel download, so all three always show the same data.
 *
 * Column types: text | number | money | percent | date
 */
abstract class TabularReport
{
    abstract public function title(): string;

    /** @return array<string, string> label => value lines shown under the title (period, currency, party…) */
    abstract public function meta(): array;

    /** @return list<array{label: string, type: string}> */
    abstract public function columns(): array;

    /** @return list<array{cells: list<mixed>, emphasis?: bool}> raw values, one per column */
    abstract public function rows(): array;

    abstract public function emptyMessage(): string;

    /** File name for the Excel download, without extension. */
    abstract public function filename(): string;

    /** @return list<mixed>|null one value per column; null means no totals row */
    public function totals(): ?array
    {
        return null;
    }

    /** Currency every amount is in, shown in the print footer. */
    public function currencyCode(): ?string
    {
        return null;
    }

    public static function format(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        // Labels placed in typed columns (e.g. "Total" in a date column) are shown as-is.
        if (in_array($type, ['money', 'number', 'percent'], true) && ! is_numeric($value)) {
            return (string) $value;
        }

        return match ($type) {
            // "+ 0.0" turns -0.0 into 0.0 so nothing prints as "-0.00".
            'money' => number_format(round((float) $value, 2) + 0.0, 2),
            'number' => number_format((float) $value),
            'percent' => number_format((float) $value, 1).'%',
            'date' => self::formatDate($value),
            default => (string) $value,
        };
    }

    private static function formatDate(mixed $value): string
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format('d/m/Y');
        }

        return preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $value)
            ? Carbon::parse($value)->format('d/m/Y')
            : (string) $value;
    }
}
