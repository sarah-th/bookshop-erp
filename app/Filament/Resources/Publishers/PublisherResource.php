<?php

namespace App\Filament\Resources\Publishers;

use App\Filament\Resources\Publishers\Pages;
use App\Models\Publisher;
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

class PublisherResource extends Resource
{
    protected static ?string $model = Publisher::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    public static function getModelLabel(): string
    {
        return __('Publisher');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Publishers');
    }

    public static function getNavigationLabel(): string
    {
        return __('Publishers');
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
                Section::make(__('Publisher Information'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('description')
                            ->label(__('Description (Arabic)'))
                            ->maxLength(255),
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

                TextColumn::make('description')
                    ->label(__('Description (Arabic)'))
                    ->placeholder('-')
                    ->searchable(),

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

    /** Admin-only delete that refuses publishers that still have books. */
    public static function guardDelete(DeleteAction $action): DeleteAction
    {
        return $action
            ->visible(fn () => FilamentAuth::isAdmin())
            ->before(function (DeleteAction $action, Publisher $record) {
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
                $inUse = $records->filter(fn (Publisher $publisher) => $publisher->isInUse());

                if ($inUse->isNotEmpty()) {
                    self::notifyInUse($inUse->pluck('name')->all());
                    $action->cancel();
                }
            });
    }

    private static function notifyInUse(array $names): void
    {
        Notification::make()
            ->title(__('Publisher in use'))
            ->body(__('These publishers have books and cannot be deleted: :names', ['names' => implode(', ', $names)]))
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
            'index' => Pages\ListPublishers::route('/'),
            'create' => Pages\CreatePublisher::route('/create'),
            'edit' => Pages\EditPublisher::route('/{record}/edit'),
        ];
    }
}