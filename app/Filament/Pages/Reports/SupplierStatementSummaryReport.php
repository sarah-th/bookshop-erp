<?php

namespace App\Filament\Pages\Reports;

use App\Reports\PartyKind;

class SupplierStatementSummaryReport extends StatementSummaryPage
{
    protected static ?string $slug = 'reports/suppliers-statement-summary';

    public static function getNavigationSort(): ?int { return 10; }

    protected static function kind(): PartyKind     { return PartyKind::Supplier; }
    protected static function titleKey(): string    { return 'Suppliers Statement Summary'; }
}
