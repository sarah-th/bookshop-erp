<?php

namespace App\Filament\Resources\PaymentMethods;

use App\Filament\Resources\PaymentMethods\Pages;
use App\Filament\Support\FilamentAuth;
use App\Models\PaymentMethod;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class PaymentMethodResource extends Resource
{
    protected static ?string $model = PaymentMethod::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    public static function getModelLabel(): string       { return __('Payment Method'); }
    public static function getPluralModelLabel(): string  { return __('Payment Methods'); }
    public static function getNavigationLabel(): string   { return __('Payment Methods'); }
    public static function getNavigationGroup(): string   { return __('Management'); }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Payment Method Information'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name (English)'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('name_ar')
                            ->label(__('Name (Arabic)'))
                            ->maxLength(255),

                        TextInput::make('grace_days')
                            ->label(__('Grace Period (Days)'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->suffix(__('days')),

                        Toggle::make('is_active')
                            ->label(__('Active'))
                            ->helperText(__('Inactive methods are hidden when choosing a payment method, but stay on existing records.'))
                            ->default(true),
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
                    ->label(__('Name (English)'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name_ar')
                    ->label(__('Name (Arabic)'))
                    ->placeholder('-')
                    ->searchable(),

                TextColumn::make('grace_days')
                    ->label(__('Grace Period (Days)'))
                    ->numeric(locale: 'en')
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label(__('Active'))
                    ->boolean(),

                TextColumn::make('clients_count')
                    ->label(__('Clients'))
                    ->counts('clients')
                    ->sortable(),

                TextColumn::make('suppliers_count')
                    ->label(__('Suppliers'))
                    ->counts('suppliers')
                    ->sortable(),

                TextColumn::make('account_statements_count')
                    ->label(__('Payments'))
                    ->counts('accountStatements')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label(__('Active')),
            ])
            ->recordActions([
                EditAction::make(),
                self::guardDelete(DeleteAction::make()),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    self::guardBulkDelete(DeleteBulkAction::make()),
                ]),
            ])
            ->defaultSort('id');
    }

    /** Admin-only delete that refuses methods still used by clients, suppliers or payments. */
    public static function guardDelete(DeleteAction $action): DeleteAction
    {
        return $action
            ->visible(fn () => FilamentAuth::isAdmin())
            ->before(function (DeleteAction $action, PaymentMethod $record) {
                if ($record->isInUse()) {
                    self::notifyInUse([$record->label]);
                    $action->cancel();
                }
            });
    }

    public static function guardBulkDelete(DeleteBulkAction $action): DeleteBulkAction
    {
        return $action
            ->visible(fn () => FilamentAuth::isAdmin())
            ->before(function (DeleteBulkAction $action, Collection $records) {
                $inUse = $records->filter(fn (PaymentMethod $method) => $method->isInUse());

                if ($inUse->isNotEmpty()) {
                    self::notifyInUse($inUse->map(fn (PaymentMethod $m) => $m->label)->all());
                    $action->cancel();
                }
            });
    }

    private static function notifyInUse(array $names): void
    {
        Notification::make()
            ->title(__('Payment method in use'))
            ->body(__('These payment methods are used by clients, suppliers or payments and cannot be deleted (you can deactivate them instead): :names', ['names' => implode(', ', $names)]))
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
            'index' => Pages\ListPaymentMethods::route('/'),
            'create' => Pages\CreatePaymentMethod::route('/create'),
            'edit' => Pages\EditPaymentMethod::route('/{record}/edit'),
        ];
    }
}
