<?php

namespace App\Filament\Pages\Reports;

use App\Reports\PartyKind;

class ClientStatementSummaryReport extends StatementSummaryPage
{
    protected static ?string $slug = 'reports/clients-statement-summary';

    public static function getNavigationSort(): ?int { return 20; }

    protected static function kind(): PartyKind     { return PartyKind::Client; }
    protected static function titleKey(): string    { return 'Clients Statement Summary'; }
}
