<?php

namespace App\Filament\Pages\Reports;

use App\Models\BookCategory;
use App\Models\BookLevel;
use App\Filament\Support\ExcelDownload;
use App\Models\Book;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Books statement: ISBN, name, current quantity and price for every book,
 * with filters and an Excel download of whatever the filters currently show.
 * "Price" is the book's cost field.
 */
class BooksStatementReport extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $slug = 'reports/books-statement';

    protected string $view = 'filament.pages.reports.books-statement';

    public static function getNavigationGroup(): string { return __('Reports'); }
    public static function getNavigationLabel(): string { return __('Books Statement'); }
    public static function getNavigationSort(): ?int    { return 40; }

    public function getTitle(): string
    {
        return __('Books Statement');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Book::query()->with('currency'))
            ->columns([
                TextColumn::make('isbn')
                    ->label(__('ISBN'))
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                TextColumn::make('name')
                    ->label(__('Book Name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('current_quantity')
                    ->label(__('Current Quantity'))
                    ->numeric()
                    ->sortable()
                    ->alignEnd()
                    ->color(fn (int $state) => match (true) {
                        $state <= 0 => 'danger',
                        $state <= 5 => 'warning',
                        default => null,
                    })
                    ->summarize(Sum::make()->label(__('Total'))),

                TextColumn::make('cost')
                    ->label(__('Price'))
                    ->sortable()
                    ->alignEnd()
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 2)),

                TextColumn::make('currency.code')
                    ->label(__('Currency'))
                    ->badge()
                    ->color('gray'),
            ])
            ->filters([
                SelectFilter::make('currency_id')
                    ->label(__('Currency'))
                    ->relationship('currency', 'code'),

                SelectFilter::make('publisher_id')
                    ->label(__('Publisher'))
                    ->relationship('publisher', 'name')
                    ->searchable()
                    ->preload(),

                SelectFilter::make('book_category_id')
                    ->label(__('Category'))
                    ->options(fn () => BookCategory::options()),

                SelectFilter::make('book_level_id')
                    ->label(__('Level'))
                    ->options(fn () => BookLevel::options()),

                TernaryFilter::make('in_stock')
                    ->label(__('Stock'))
                    ->trueLabel(__('In Stock'))
                    ->falseLabel(__('Out of Stock'))
                    ->queries(
                        true: fn (Builder $query) => $query->where('current_quantity', '>', 0),
                        false: fn (Builder $query) => $query->where('current_quantity', '<=', 0),
                    ),
            ])
            ->headerActions([
                ExcelDownload::action('books-statement', fn () => [
                    ExcelDownload::text('isbn', __('ISBN')),
                    ExcelDownload::text('name', __('Book Name')),
                    ExcelDownload::number('current_quantity', __('Current Quantity')),
                    ExcelDownload::number('cost', __('Price')),
                    ExcelDownload::text('currency.code', __('Currency')),
                ]),
            ])
            ->defaultSort('name')
            ->paginated([25, 50, 100, 'all'])
            ->defaultPaginationPageOption(50);
    }
}
