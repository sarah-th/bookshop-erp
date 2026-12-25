<?php

namespace App\Filament\Resources\Clients;

use App\Enums\ClientType;
use App\Filament\Support\PaymentMethodFields;
use App\Filament\Resources\Clients\Pages;
use App\Models\Client;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Illuminate\Support\Collection;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use HasAdminOnlyDelete;
use App\Filament\Support\FilamentAuth;
use App\Filament\Support\ExcelDownload;

class ClientResource extends Resource
{
    protected static ?string $model = Client::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    public static function getModelLabel(): string
    {
        return __('Client');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Clients');
    }

    public static function getNavigationLabel(): string
    {
        return __('Clients');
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
                Section::make(__('Client Information'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),

                        Select::make('type')
                            ->label(__('Type'))
                            ->options(ClientType::class)
                            ->required()
                            ->native(false),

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

                        Toggle::make('is_local')
                            ->label(__('Local Client'))
                            ->default(true)
                            ->inline(false),

                        PaymentMethodFields::select(withDefault: true),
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

                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge()
                    ->color(fn (ClientType $state): string => match ($state) {
                        ClientType::COMPANY => 'primary',
                        ClientType::SCHOOL => 'success',
                    }),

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
                    ->label(__('Local Client'))
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label(__('Created At'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->headerActions([
                ExcelDownload::action('clients', fn () => self::excelColumns()),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('Type'))
                    ->options(ClientType::class),
                PaymentMethodFields::filter(),
                TernaryFilter::make('is_local')->label(__('Local Client')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                self::guardDelete(DeleteAction::make()),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    self::guardBulkDelete(DeleteBulkAction::make()),
                    ExcelDownload::bulkAction('clients', fn () => self::excelColumns()),
                ]),
            ]);
    }

    /** Columns for the "Download Excel" buttons. */
    private static function excelColumns(): array
    {
        return [
            ExcelDownload::text('id', __('Code')),
            ExcelDownload::text('name', __('Name')),
            ExcelDownload::enum('type', __('Type')),
            ExcelDownload::text('phone', __('Phone')),
            ExcelDownload::text('fax', __('Fax')),
            ExcelDownload::text('email', __('Email')),
            ExcelDownload::text('address', __('Address')),
            ExcelDownload::text('paymentMethod.label', __('Payment Method')),
            ExcelDownload::yesNo('is_local', __('Local Client')),
        ];
    }

    /** Admin-only delete that refuses clients with invoices, quotations or payments. */
    public static function guardDelete(DeleteAction $action): DeleteAction
    {
        return $action
            ->visible(fn () => FilamentAuth::isAdmin())
            ->before(function (DeleteAction $action, Client $record) {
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
                $inUse = $records->filter(fn (Client $client) => $client->isInUse());

                if ($inUse->isNotEmpty()) {
                    self::notifyInUse($inUse->pluck('name')->all());
                    $action->cancel();
                }
            });
    }

    private static function notifyInUse(array $names): void
    {
        Notification::make()
            ->title(__('Client in use'))
            ->body(__('These clients have invoices, quotations, book orders or payments and cannot be deleted: :names', ['names' => implode(', ', $names)]))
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
            'index' => Pages\ListClients::route('/'),
            'create' => Pages\CreateClient::route('/create'),
            'edit' => Pages\EditClient::route('/{record}/edit'),
        ];
    }
}
