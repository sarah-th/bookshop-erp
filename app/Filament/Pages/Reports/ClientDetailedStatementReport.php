<?php

namespace App\Filament\Pages\Reports;

use App\Reports\PartyKind;

class ClientDetailedStatementReport extends StatementDetailPage
{
    protected static ?string $slug = 'reports/client-detailed-statement';

    public static function getNavigationSort(): ?int { return 21; }

    protected static function kind(): PartyKind     { return PartyKind::Client; }
    protected static function titleKey(): string    { return 'Client Detailed Statement'; }
}
