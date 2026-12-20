<?php

namespace App\Filament\Actions;

use App\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource;
use App\Models\PurchaseInvoice;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * "Create Purchase Invoice" on an order request: opens a new purchase invoice
 * pre-filled from it. Hidden once an invoice has been created from the order.
 */
class CreatePurchaseInvoiceAction
{
    public static function make(): Action
    {
        return Action::make('create_purchase_invoice')
            ->label(__('Create Purchase Invoice'))
            ->icon(Heroicon::OutlinedDocumentPlus)
            ->color('success')
            ->visible(fn ($record) => ! PurchaseInvoice::where('order_request_id', $record->id)->exists())
            ->action(function ($record) {
                redirect(PurchaseInvoiceResource::getUrl('create', [
                    'order_request_id' => $record->id,
                ]));
            });
    }
}
