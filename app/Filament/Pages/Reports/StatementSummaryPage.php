<?php

namespace App\Filament\Pages\Reports;

use App\Reports\PartyKind;
use App\Reports\StatementSummary;
use App\Reports\TabularReport;

/** Statement summary (الموقف المالي): one line per supplier/client for a period. */
abstract class StatementSummaryPage extends ReportPage
{
    abstract protected static function kind(): PartyKind;

    protected function filterComponents(): array
    {
        return [...static::periodFields(), static::currencyField()];
    }

    protected function defaultFilters(): array
    {
        return [
            'from' => now()->startOfYear()->toDateString(),
            'to' => now()->toDateString(),
            'currency_id' => static::defaultCurrencyId(),
        ];
    }

    public static function buildReport(array $filters): ?TabularReport
    {
        $period = static::parsePeriod($filters);
        $currency = static::parseCurrency($filters);

        return $period && $currency ? new StatementSummary(static::kind(), ...$period, currency: $currency) : null;
    }
}
