<?php

namespace App\Filament\Resources\Currencies;


use App\Filament\Resources\Currencies\Pages;
use App\Models\Currency;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use HasAdminOnlyDelete;
use App\Filament\Support\FilamentAuth;

class CurrencyResource extends Resource
{
    protected static ?string $model = Currency::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCurrencyDollar;

    public static function getModelLabel(): string
    {
        return __('Currency');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Currencies');
    }

    public static function getNavigationLabel(): string
    {
        return __('Currencies');
    }

    public static function getNavigationGroup(): string
    {
        return __('Management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Currency Information'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('code')
                            ->label(__('Code'))
                            ->required()
                            ->maxLength(3)
                            ->unique(ignoreRecord: true)
                            ->placeholder('EGP'),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('code')
                    ->label(__('Code'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('books_count')
                    ->label(__('Books'))
                    ->counts('books')
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                self::guardDelete(DeleteAction::make()),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    self::guardBulkDelete(DeleteBulkAction::make()),
                ]),
            ]);
    }

    /** Admin-only delete that refuses currencies still used by books or payments. */
    public static function guardDelete(DeleteAction $action): DeleteAction
    {
        return $action
            ->visible(fn () => FilamentAuth::isAdmin())
            ->before(function (DeleteAction $action, Currency $record) {
                if ($record->isInUse()) {
                    self::notifyInUse([$record->code]);
                    $action->cancel();
                }
            });
    }

    public static function guardBulkDelete(DeleteBulkAction $action): DeleteBulkAction
    {
        return $action
            ->visible(fn () => FilamentAuth::isAdmin())
            ->before(function (DeleteBulkAction $action, Collection $records) {
                $inUse = $records->filter(fn (Currency $currency) => $currency->isInUse());

                if ($inUse->isNotEmpty()) {
                    self::notifyInUse($inUse->pluck('code')->all());
                    $action->cancel();
                }
            });
    }

    private static function notifyInUse(array $codes): void
    {
        Notification::make()
            ->title(__('Currency in use'))
            ->body(__('These currencies are used by books or payments and cannot be deleted: :codes', ['codes' => implode(', ', $codes)]))
            ->danger()
            ->send();
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCurrencies::route('/'),
            'create' => Pages\CreateCurrency::route('/create'),
            'edit' => Pages\EditCurrency::route('/{record}/edit'),
        ];
    }
}