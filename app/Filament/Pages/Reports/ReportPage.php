<?php

namespace App\Filament\Pages\Reports;

use App\Exports\ReportExport;
use App\Models\Currency;
use App\Reports\TabularReport;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Base page for the table reports: a filters bar, the report table, a Print
 * button (browser print view, so Arabic renders correctly) and an Excel download.
 *
 * To add a report: subclass this, set $slug to "reports/<key>", implement the
 * abstract methods, and add the class to PAGES.
 */
abstract class ReportPage extends Page
{
    /** Every report built on this page. Registered in the panel and used by the print route. */
    public const PAGES = [
        SupplierStatementSummaryReport::class,
        SupplierDetailedStatementReport::class,
        ClientStatementSummaryReport::class,
        ClientDetailedStatementReport::class,
        SalesReport::class,
    ];

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected string $view = 'filament.pages.reports.report';

    public ?array $filters = [];

    private ?TabularReport $report = null;

    private ?string $reportFor = null;

    /** Translation key of the report title (also the menu label). */
    abstract protected static function titleKey(): string;

    /** @return array<\Filament\Schemas\Components\Component> filter fields, named as the keys buildReport() reads */
    abstract protected function filterComponents(): array;

    abstract protected function defaultFilters(): array;

    /** Builds the report from filter values; null while the filters are incomplete or invalid. */
    abstract public static function buildReport(array $filters): ?TabularReport;

    public static function getNavigationGroup(): string { return __('Reports'); }
    public static function getNavigationLabel(): string { return __(static::titleKey()); }

    public function getTitle(): string
    {
        return __(static::titleKey());
    }

    /** URL key, e.g. "sales" for slug "reports/sales". */
    public static function key(): string
    {
        return Str::after(static::$slug, 'reports/');
    }

    /** @return class-string<ReportPage>|null */
    public static function findByKey(string $key): ?string
    {
        foreach (self::PAGES as $page) {
            if ($page::key() === $key) {
                return $page;
            }
        }

        return null;
    }

    public function mount(): void
    {
        $this->form->fill($this->defaultFilters());
    }

    public function form(Schema $schema): Schema
    {
        $components = $this->filterComponents();

        return $schema
            ->components([Grid::make(min(4, count($components)))->schema($components)])
            ->statePath('filters');
    }

    /** The report for the current filters, built once per request. */
    public function report(): ?TabularReport
    {
        $for = json_encode($this->filters);

        if ($this->reportFor !== $for) {
            $this->report = static::buildReport($this->filters ?? []);
            $this->reportFor = $for;
        }

        return $this->report;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label(__('Print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->disabled(fn () => ! $this->report())
                ->url(fn () => $this->report()
                    ? route('reports.print', ['report' => static::key()] + array_filter($this->filters ?? [], fn ($v) => $v !== null && $v !== ''))
                    : null)
                ->openUrlInNewTab(),

            Action::make('downloadExcel')
                ->label(__('Download Excel'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('success')
                ->disabled(fn () => ! $this->report())
                ->action(function () {
                    $report = $this->report();

                    return $report ? Excel::download(new ReportExport($report), $report->filename().'.xlsx') : null;
                }),
        ];
    }

    // ── Shared filter fields and parsing ──────────────────────────────

    protected static function dateField(string $name, string $label): DatePicker
    {
        return DatePicker::make($name)->label($label)->required()->live();
    }

    /** "Period From" and "Period To" fields. */
    protected static function periodFields(): array
    {
        return [
            static::dateField('from', __('Period From')),
            static::dateField('to', __('Period To'))->afterOrEqual('from'),
        ];
    }

    protected static function currencyField(): Select
    {
        return Select::make('currency_id')
            ->label(__('Currency'))
            ->options(fn () => Currency::orderBy('code')->pluck('code', 'id'))
            ->required()
            ->native(false)
            ->live();
    }

    protected static function defaultCurrencyId(): ?int
    {
        return Currency::where('code', 'EGP')->value('id') ?? Currency::value('id');
    }

    protected static function parseDate(mixed $value): ?Carbon
    {
        if (empty($value) || ! is_string($value)) {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{0: Carbon, 1: Carbon}|null from/to, or null if missing or reversed */
    protected static function parsePeriod(array $filters): ?array
    {
        $from = static::parseDate($filters['from'] ?? null);
        $to = static::parseDate($filters['to'] ?? null);

        return $from && $to && $from->lte($to) ? [$from, $to] : null;
    }

    protected static function parseCurrency(array $filters): ?Currency
    {
        return is_numeric($filters['currency_id'] ?? null) ? Currency::find($filters['currency_id']) : null;
    }
}
