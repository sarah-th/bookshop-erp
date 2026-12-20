<?php

namespace App\Filament\Resources\Suppliers;

use App\Filament\Support\PaymentMethodFields;
use App\Filament\Resources\Suppliers\Pages;
use App\Models\Supplier;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use HasAdminOnlyDelete;
use App\Filament\Support\FilamentAuth;
use App\Filament\Support\ExcelDownload;

class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTruck;

    // Arabic labels
    public static function getModelLabel(): string
    {
        return __('Supplier');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Suppliers');
    }

    public static function getNavigationLabel(): string
    {
        return __('Suppliers');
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
                Section::make(__('Supplier Information'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('phone')
                            ->label(__('Phone'))
                            ->tel()
                            ->maxLength(255),

                        TextInput::make('fax')
                            ->label(__('Fax'))
                            ->tel()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label(__('Email'))
                            ->email()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Textarea::make('address')
                            ->label(__('Address'))
                            ->rows(3)
                            ->columnSpanFull(),

                        PaymentMethodFields::select(withDefault: true),

                        Toggle::make('is_local')
                            ->label(__('Local Supplier'))
                            ->default(true)
                            ->inline(false),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label(__('Code'))
                    ->sortable(),

                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('phone')
                    ->label(__('Phone'))
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('fax')
                    ->label(__('Fax'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                PaymentMethodFields::column(),

                IconColumn::make('is_local')
                    ->label(__('Local Supplier'))
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                ExcelDownload::action('suppliers', fn () => self::excelColumns()),
            ])
            ->filters([
                TernaryFilter::make('is_local')->label(__('Local Supplier')),

                PaymentMethodFields::filter(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                self::guardDelete(DeleteAction::make()),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    self::guardBulkDelete(DeleteBulkAction::make()),
                    ExcelDownload::bulkAction('suppliers', fn () => self::excelColumns()),
                ]),
            ]);
    }

    /** Columns for the "Download Excel" buttons. */
    private static function excelColumns(): array
    {
        return [
            ExcelDownload::text('id', __('Code')),
            ExcelDownload::text('name', __('Name')),
            ExcelDownload::text('phone', __('Phone')),
            ExcelDownload::text('fax', __('Fax')),
            ExcelDownload::text('email', __('Email')),
            ExcelDownload::text('address', __('Address')),
            ExcelDownload::text('paymentMethod.label', __('Payment Method')),
            ExcelDownload::yesNo('is_local', __('Local Supplier')),
        ];
    }

    /** Admin-only delete that refuses suppliers with books, purchase invoices or payments. */
    public static function guardDelete(DeleteAction $action): DeleteAction
    {
        return $action
            ->visible(fn () => FilamentAuth::isAdmin())
            ->before(function (DeleteAction $action, Supplier $record) {
                if ($record->isInUse()) {
                    self::notifyInUse([$record->name]);
                    $action->cancel();
                }
            });
    }

    public static function guardBulkDelete(DeleteBulkAction $action): DeleteBulkAction
    {
        return $action
            ->visible(fn () => FilamentAuth::isAdmin())
            ->before(function (DeleteBulkAction $action, Collection $records) {
                $inUse = $records->filter(fn (Supplier $supplier) => $supplier->isInUse());

                if ($inUse->isNotEmpty()) {
                    self::notifyInUse($inUse->pluck('name')->all());
                    $action->cancel();
                }
            });
    }

    private static function notifyInUse(array $names): void
    {
        Notification::make()
            ->title(__('Supplier in use'))
            ->body(__('These suppliers have books, order requests, purchase invoices or payments and cannot be deleted: :names', ['names' => implode(', ', $names)]))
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
            'index' => Pages\ListSuppliers::route('/'),
            'create' => Pages\CreateSupplier::route('/create'),
            'edit' => Pages\EditSupplier::route('/{record}/edit'),
        ];
    }
}