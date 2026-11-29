<?php

namespace App\Filament\Pages\Reports;

use App\Reports\SalesSummary;
use App\Reports\TabularReport;
use Filament\Forms\Components\Select;

/** Sales by client, book, publisher, subject, grade level or month. */
class SalesReport extends ReportPage
{
    protected static ?string $slug = 'reports/sales';

    public static function getNavigationSort(): ?int { return 30; }

    protected static function titleKey(): string { return 'Sales Report'; }

    protected function filterComponents(): array
    {
        return [
            ...static::periodFields(),
            static::currencyField(),
            Select::make('group_by')
                ->label(__('Group By'))
                ->options(SalesSummary::groupOptions())
                ->required()
                ->native(false)
                ->live(),
        ];
    }

    protected function defaultFilters(): array
    {
        return [
            'from' => now()->startOfYear()->toDateString(),
            'to' => now()->toDateString(),
            'currency_id' => static::defaultCurrencyId(),
            'group_by' => 'client',
        ];
    }

    public static function buildReport(array $filters): ?TabularReport
    {
        $period = static::parsePeriod($filters);
        $currency = static::parseCurrency($filters);
        $groupBy = $filters['group_by'] ?? null;

        return $period && $currency && in_array($groupBy, SalesSummary::GROUPS, true)
            ? new SalesSummary(...$period, currency: $currency, groupBy: $groupBy)
            : null;
    }
}
