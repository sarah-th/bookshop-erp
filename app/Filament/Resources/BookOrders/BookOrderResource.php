<?php

namespace App\Filament\Resources\BookOrders;

use App\Filament\Resources\BookOrders\Pages;
use App\Filament\Support\FilamentAuth;
use App\Models\Book;
use App\Models\BookOrder;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Book orders (Sales): a client's list of books — ISBN, title and quantity, no
 * prices — with an optional attached file. Downloadable and printable as a PDF.
 */
class BookOrderResource extends Resource
{
    protected static ?string $model = BookOrder::class;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    /** File types accepted as an attachment: PDF, images, Word, Excel, CSV. */
    public const ATTACHMENT_TYPES = [
        'application/pdf',
        'image/jpeg', 'image/png', 'image/webp',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/csv', 'text/plain',
    ];

    public static function getModelLabel(): string       { return __('Book Order'); }
    public static function getPluralModelLabel(): string  { return __('Book Orders'); }
    public static function getNavigationLabel(): string   { return __('Book Orders'); }
    public static function getNavigationGroup(): string   { return __('Sales'); }
    public static function getNavigationSort(): ?int      { return 1; }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Book Order Information'))
                    ->schema([
                        TextInput::make('order_number')
                            ->label(__('Order Number'))
                            ->default(fn () => BookOrder::generateNumber())
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->disabled()
                            ->dehydrated(),

                        Select::make('client_id')
                            ->label(__('Client'))
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->native(false)
                            ->live(),

                        DatePicker::make('date')
                            ->label(__('Date'))
                            ->default(now())
                            ->required()
                            ->native(false),

                        FileUpload::make('attachment_path')
                            ->label(__('Attachment'))
                            ->helperText(__('Optional. PDF, Word, Excel, CSV or image, up to 10 MB.'))
                            ->disk(BookOrder::ATTACHMENT_DISK)
                            ->directory(BookOrder::ATTACHMENT_DIRECTORY)
                            ->visibility('private')
                            ->storeFileNamesIn('attachment_name')
                            ->acceptedFileTypes(self::ATTACHMENT_TYPES)
                            ->maxSize(10240)
                            ->previewable(false),

                        Textarea::make('notes')
                            ->label(__('Notes'))
                            ->rows(2)
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // The books appear once a client has been chosen.
                Section::make(__('Books'))
                    ->visible(fn (Get $get) => filled($get('client_id')))
                    ->schema([
                        Repeater::make('items')
                            ->label('')
                            ->relationship()
                            ->minItems(1)
                            ->schema([
                                Select::make('book_id')
                                    ->label(__('Book (ISBN — Title)'))
                                    ->options(fn () => self::bookOptions())
                                    ->searchable()
                                    ->required()
                                    ->native(false)
                                    ->distinct()
                                    ->columnSpan(4),

                                TextInput::make('quantity')
                                    ->label(__('Quantity'))
                                    ->numeric()
                                    ->integer()
                                    ->default(1)
                                    ->minValue(1)
                                    ->required()
                                    ->columnSpan(1),
                            ])
                            ->columns(5)
                            ->defaultItems(1)
                            ->addActionLabel(__('Add Book'))
                            ->reorderable()
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    /** "ISBN — Title" for every book, so a book can be found by either. */
    public static function bookOptions(): array
    {
        return Book::query()->orderBy('name')->get(['id', 'isbn', 'name'])
            ->mapWithKeys(fn (Book $book) => [$book->id => "{$book->isbn} — {$book->name}"])
            ->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->label(__('Order Number'))
                    ->searchable()
                    ->sortable()
                    ->url(fn ($record) => self::getUrl('view', ['record' => $record])),

                TextColumn::make('client.name')
                    ->label(__('Client'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('date')
                    ->label(__('Date'))
                    ->date('d/m/Y')
                    ->sortable(),

                TextColumn::make('items_count')
                    ->label(__('Books'))
                    ->counts('items')
                    ->sortable(),

                TextColumn::make('items_sum_quantity')
                    ->label(__('Total Quantity'))
                    ->sum('items', 'quantity')
                    ->numeric(locale: 'en')
                    ->sortable(),

                IconColumn::make('has_attachment')
                    ->label(__('Attachment'))
                    ->state(fn (BookOrder $record) => filled($record->attachment_path))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('client_id')
                    ->label(__('Client'))
                    ->relationship('client', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                self::downloadAttachmentAction(),
                DeleteAction::make()->visible(fn () => FilamentAuth::isAdmin()),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->visible(fn () => FilamentAuth::isAdmin()),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    /** Downloads the attached file (only shown when there is one). */
    public static function downloadAttachmentAction(): Action
    {
        return Action::make('download_attachment')
            ->label(__('Download Attachment'))
            ->icon(Heroicon::OutlinedPaperClip)
            ->color('gray')
            ->visible(fn (BookOrder $record) => filled($record->attachment_path))
            ->url(fn (BookOrder $record) => route('book_order.attachment', $record));
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookOrders::route('/'),
            'create' => Pages\CreateBookOrder::route('/create'),
            'view' => Pages\ViewBookOrder::route('/{record}'),
            'edit' => Pages\EditBookOrder::route('/{record}/edit'),
        ];
    }
}
