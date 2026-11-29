<?php

namespace App\Filament\Pages\Reports;

use App\Reports\PartyKind;
use App\Reports\StatementDetail;
use App\Reports\TabularReport;
use Filament\Forms\Components\Select;

/** Detailed statement (كشف حساب تفصيلي) for one supplier/client, with a running balance. */
abstract class StatementDetailPage extends ReportPage
{
    abstract protected static function kind(): PartyKind;

    protected function filterComponents(): array
    {
        $kind = static::kind();

        return [
            Select::make('party_id')
                ->label($kind->label('party'))
                ->options(fn () => $kind->partyModel()::orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->required()
                ->native(false)
                ->live(),
            ...static::periodFields(),
            static::currencyField(),
        ];
    }

    protected function defaultFilters(): array
    {
        return [
            'party_id' => request()->integer('party_id') ?: null,
            'from' => now()->startOfYear()->toDateString(),
            'to' => now()->toDateString(),
            'currency_id' => static::defaultCurrencyId(),
        ];
    }

    public static function buildReport(array $filters): ?TabularReport
    {
        $period = static::parsePeriod($filters);
        $currency = static::parseCurrency($filters);
        $party = is_numeric($filters['party_id'] ?? null) ? static::kind()->partyModel()::find($filters['party_id']) : null;

        return $period && $currency && $party
            ? new StatementDetail(static::kind(), $party, ...$period, currency: $currency)
            : null;
    }
}
