<?php

namespace App\Filament\Pages\Reports;

use App\Reports\PartyKind;

class SupplierDetailedStatementReport extends StatementDetailPage
{
    protected static ?string $slug = 'reports/supplier-detailed-statement';

    public static function getNavigationSort(): ?int { return 11; }

    protected static function kind(): PartyKind     { return PartyKind::Supplier; }
    protected static function titleKey(): string    { return 'Supplier Detailed Statement'; }
}
