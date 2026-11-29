<?php

namespace App\Filament\Resources\Clients;

use App\Enums\ClientType;
use App\Enums\PaymentMethod;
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
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label(__('Email'))
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Textarea::make('address')
                            ->label(__('Address'))
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),

                        Select::make('payment_method')
                            ->label(__('Payment Method'))
                            ->options(PaymentMethod::class)
                            ->required()
                            ->native(false),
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
                    ->label('#')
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
                    ->searchable(),

                TextColumn::make('email')
                    ->label(__('Email'))
                    ->searchable(),

                TextColumn::make('payment_method')
                    ->label(__('Payment Method'))
                    ->badge(),

                TextColumn::make('address')
                    ->label(__('Address'))
                    ->limit(30),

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
                SelectFilter::make('payment_method')
                    ->label(__('Payment Method'))
                    ->options(PaymentMethod::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()->visible(fn () => FilamentAuth::isAdmin()),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->visible(fn () => FilamentAuth::isAdmin()),
                    ExcelDownload::bulkAction('clients', fn () => self::excelColumns()),
                ]),
            ]);
    }

    /** Columns for the "Download Excel" buttons. */
    private static function excelColumns(): array
    {
        return [
            ExcelDownload::text('id', '#'),
            ExcelDownload::text('name', __('Name')),
            ExcelDownload::enum('type', __('Type')),
            ExcelDownload::text('phone', __('Phone')),
            ExcelDownload::text('email', __('Email')),
            ExcelDownload::text('address', __('Address')),
            ExcelDownload::enum('payment_method', __('Payment Method')),
        ];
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
