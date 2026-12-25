<?php

namespace App\Filament\Resources\BookOrders\Pages;

use App\Filament\Resources\BookOrders\BookOrderResource;
use App\Filament\Support\FilamentAuth;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;

class ViewBookOrder extends ViewRecord
{
    protected static string $resource = BookOrderResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Book Order Information'))
                    ->schema([
                        TextEntry::make('order_number')
                            ->label(__('Order Number'))
                            ->weight(FontWeight::Bold),

                        TextEntry::make('client.name')
                            ->label(__('Client')),

                        TextEntry::make('date')
                            ->label(__('Date'))
                            ->date('d/m/Y'),

                        TextEntry::make('attachment_name')
                            ->label(__('Attachment'))
                            ->placeholder('-')
                            ->url(fn ($record) => filled($record->attachment_path) ? route('book_order.attachment', $record) : null),

                        TextEntry::make('notes')
                            ->label(__('Notes'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('Books'))
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                TextEntry::make('book.isbn')
                                    ->label(__('ISBN'))
                                    ->columnSpan(2),

                                TextEntry::make('book.name')
                                    ->label(__('Title'))
                                    ->columnSpan(4),

                                TextEntry::make('quantity')
                                    ->label(__('Quantity'))
                                    ->weight(FontWeight::Bold)
                                    ->columnSpan(1),
                            ])
                            ->columns(7)
                            ->columnSpanFull(),

                        TextEntry::make('total_quantity')
                            ->label(__('Total Quantity'))
                            ->state(fn ($record) => $record->items->sum('quantity'))
                            ->weight(FontWeight::Bold),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make()->visible(fn () => FilamentAuth::isAdmin()),
            Actions\Action::make('download_pdf')
                ->label(__('Download PDF'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(fn () => $this->downloadPdf()),
            Actions\Action::make('print')
                ->label(__('Print'))
                ->icon('heroicon-o-printer')
                ->color('info')
                ->url(fn () => route('book_order.print', $this->record))
                ->openUrlInNewTab(),
            BookOrderResource::downloadAttachmentAction(),
        ];
    }

    protected function downloadPdf()
    {
        $order = $this->record->load('client', 'items.book.publisher');
        $pdf = Pdf::loadView('pdf.book_order', compact('order'));

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'book-order-'.$order->order_number.'.pdf');
    }
}
