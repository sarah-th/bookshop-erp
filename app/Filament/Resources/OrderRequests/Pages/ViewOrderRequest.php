<?php

namespace App\Filament\Resources\OrderRequests\Pages;


use App\Filament\Resources\OrderRequests\OrderRequestResource;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use App\Filament\Actions\CreatePurchaseInvoiceAction;
use HasAdminOnlyDelete;
use App\Filament\Support\FilamentAuth;

class ViewOrderRequest extends ViewRecord
{
    protected static string $resource = OrderRequestResource::class;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Order Request Information'))
                    ->schema([
                        TextEntry::make('order_number')
                            ->label(__('Order Number'))
                            ->weight(FontWeight::Bold),

                        TextEntry::make('supplier.name')
                            ->label(__('Supplier')),

                        TextEntry::make('date')
                            ->label(__('Date'))
                            ->date('d/m/Y'),

                        TextEntry::make('valid_until')
                            ->label(__('Valid Until'))
                            ->date('d/m/Y')
                            ->placeholder('-'),

                        TextEntry::make('purchaseInvoice.invoice_number')
                            ->label(__('Purchase Invoice'))
                            ->placeholder('-')
                            ->url(fn ($record) => $record->purchaseInvoice
                                ? \App\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource::getUrl('view', ['record' => $record->purchaseInvoice])
                                : null),

                        TextEntry::make('notes')
                            ->label(__('Notes'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make(__('Order Request Items'))
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                TextEntry::make('book.name')
                                    ->label(__('Book'))
                                    ->columnSpan(3),

                                TextEntry::make('book.isbn')
                                    ->label(__('ISBN'))
                                    ->columnSpan(2),

                                TextEntry::make('quantity')
                                    ->label(__('Quantity'))
                                    ->columnSpan(1),

                                TextEntry::make('unit_price')
                                    ->label(__('Unit Price'))
                                    ->money('EGP', locale: 'en')
                                    ->columnSpan(2),

                                TextEntry::make('discount')
                                    ->label(__('Discount %'))
                                    ->suffix('%')
                                    ->columnSpan(2),

                                TextEntry::make('net_value')
                                    ->label(__('Net Value'))
                                    ->money('EGP', locale: 'en')
                                    ->weight(FontWeight::Bold)
                                    ->columnSpan(2),
                            ])
                            ->columns(10)
                            ->columnSpanFull(),
                    ])
                    ->columnSpanFull(),

                Section::make(__('Totals'))
                    ->schema([
                        TextEntry::make('subtotal')
                            ->label(__('Subtotal'))
                            ->money('EGP', locale: 'en'),

                        TextEntry::make('general_discount')
                            ->label(__('General Discount %'))
                            ->suffix('%'),

                        TextEntry::make('general_discount_amount')
                            ->label(__('Discount Amount'))
                            ->money('EGP', locale: 'en'),

                        TextEntry::make('total')
                            ->label(__('Total'))
                            ->money('EGP', locale: 'en')
                            ->weight(FontWeight::Bold),
                    ])
                    ->columns(4)
                    ->columnSpanFull(),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
            Actions\DeleteAction::make()->visible(fn () => FilamentAuth::isAdmin()),
            CreatePurchaseInvoiceAction::make(),
            Actions\Action::make('download_pdf')
                ->label(__('Download PDF'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    return $this->downloadPdf();
                }),
            Actions\Action::make('print')
                ->label(__('Print'))
                ->icon('heroicon-o-printer')
                ->color('info')
                ->url(fn () => route('order_request.print', $this->record))
                ->openUrlInNewTab(),
        ];
    }

    protected function downloadPdf()
    {
        $order = $this->record->load('supplier', 'items.book.publisher');
        $pdf = Pdf::loadView('pdf.order_request', compact('order'));

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'order-request-' . $order->order_number . '.pdf');
    }
}