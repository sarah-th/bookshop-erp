<?php

namespace App\Filament\Resources\BookCategories;

use App\Filament\Resources\BookCategories\Pages;
use App\Filament\Support\FilamentAuth;
use App\Models\BookCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class BookCategoryResource extends Resource
{
    protected static ?string $model = BookCategory::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function getModelLabel(): string       { return __('Category'); }
    public static function getPluralModelLabel(): string  { return __('Categories'); }
    public static function getNavigationLabel(): string   { return __('Categories'); }
    public static function getNavigationGroup(): string   { return __('Management'); }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Category Information'))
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

    /** Admin-only delete that refuses categories still used by books. */
    public static function guardDelete(DeleteAction $action): DeleteAction
    {
        return $action
            ->visible(fn () => FilamentAuth::isAdmin())
            ->before(function (DeleteAction $action, BookCategory $record) {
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
                $inUse = $records->filter(fn (BookCategory $category) => $category->isInUse());

                if ($inUse->isNotEmpty()) {
                    self::notifyInUse($inUse->map(fn (BookCategory $c) => $c->label)->all());
                    $action->cancel();
                }
            });
    }

    private static function notifyInUse(array $names): void
    {
        Notification::make()
            ->title(__('Category in use'))
            ->body(__('These categories are used by books and cannot be deleted: :names', ['names' => implode(', ', $names)]))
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
            'index' => Pages\ListBookCategories::route('/'),
            'create' => Pages\CreateBookCategory::route('/create'),
            'edit' => Pages\EditBookCategory::route('/{record}/edit'),
        ];
    }
}
