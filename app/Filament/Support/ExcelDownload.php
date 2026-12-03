<?php

namespace App\Filament\Support;

use App\Exports\TextSafeExcelExport;
use Closure;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use pxlrbt\FilamentExcel\Columns\Column;

/**
 * "Download Excel" actions for Filament tables.
 *
 * The header action downloads every row matching the current search/filters;
 * the bulk action downloads only the selected rows. Both use the same columns.
 */
class ExcelDownload
{
    /** @param  Closure(): array<Column>  $columns */
    public static function action(string $filename, Closure $columns): ExportAction
    {
        return ExportAction::make('downloadExcel')
            ->label(__('Download Excel'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('success')
            ->exports([self::export($filename, $columns)]);
    }

    /** @param  Closure(): array<Column>  $columns */
    public static function bulkAction(string $filename, Closure $columns): ExportBulkAction
    {
        return ExportBulkAction::make('downloadExcelSelected')
            ->label(__('Download Selected (Excel)'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->exports([self::export($filename.'-selected', $columns)]);
    }

    private static function export(string $filename, Closure $columns): TextSafeExcelExport
    {
        $columns = $columns();

        return TextSafeExcelExport::make()
            ->fromTable() // use the table's current search, filters and sorting
            ->withFilename(fn () => $filename.'-'.now()->format('Y-m-d'))
            ->withColumns($columns)
            ->only(array_map(fn (Column $column) => $column->getName(), $columns));
    }

    /** Plain text column (text stays text in Excel, e.g. phone numbers keep their leading zero). */
    public static function text(string $name, string $heading): Column
    {
        return Column::make($name)
            ->heading($heading)
            ->formatStateUsing(fn ($state) => $state === null ? '' : (string) $state);
    }

    /** Numeric column, so Excel can sum it. */
    public static function number(string $name, string $heading): Column
    {
        return Column::make($name)
            ->heading($heading)
            ->formatStateUsing(fn ($state) => $state === null ? null : (float) $state);
    }

    public static function date(string $name, string $heading): Column
    {
        return Column::make($name)
            ->heading($heading)
            ->formatStateUsing(fn ($state) => $state ? \Illuminate\Support\Carbon::parse($state)->format('d/m/Y') : '');
    }

    /** Boolean column, exported as a translated Yes / No. */
    public static function yesNo(string $name, string $heading): Column
    {
        return Column::make($name)
            ->heading($heading)
            ->formatStateUsing(fn ($state) => $state ? __('Yes') : __('No'));
    }

    /** Enum column, exported as its translated label (e.g. "نقدي" rather than "cash"). */
    public static function enum(string $name, string $heading): Column
    {
        return Column::make($name)
            ->heading($heading)
            ->formatStateUsing(fn ($state) => match (true) {
                $state instanceof HasLabel => (string) $state->getLabel(),
                $state instanceof \BackedEnum => (string) $state->value,
                default => (string) $state,
            });
    }
}
