<?php
// app/Filament/Resources/PurchaseInvoices/Pages/CreatePurchaseInvoice.php
namespace App\Filament\Resources\PurchaseInvoices\Pages;
use App\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource;
use App\Filament\Concerns\ValidatesInvoiceCurrency;
use App\Models\OrderRequest;
use App\Models\PurchaseInvoice;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchaseInvoice extends CreateRecord
{
    use ValidatesInvoiceCurrency;

    protected static string $resource = PurchaseInvoiceResource::class;

    protected array $itemsData = [];

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    /** Opened from an order request (?order_request_id=…): fill the form from it. */
    public function mount(): void
    {
        parent::mount();

        $order = OrderRequest::with('items')->find(request('order_request_id'));
        if (! $order) {
            return;
        }

        $this->form->fill([
            'invoice_number'          => PurchaseInvoice::generateNumber(),
            'order_request_id'        => $order->id,
            'supplier_id'             => (string) $order->supplier_id,
            'date'                    => now()->toDateString(),
            'subtotal'                => $order->subtotal,
            'general_discount'        => $order->general_discount,
            'general_discount_amount' => $order->general_discount_amount,
            'total'                   => $order->total,
            'notes'                   => $order->notes,
            'items'                   => $order->items->map(fn ($item) => [
                'book_id'    => (string) $item->book_id,
                'quantity'   => $item->quantity,
                'unit_price' => $item->unit_price,
                'discount'   => $item->discount,
                'net_value'  => $item->net_value,
            ])->toArray(),
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! PurchaseInvoiceResource::validateCurrency($data['items'] ?? [])) {
            Notification::make()
                ->title(__('Currency Mismatch'))
                ->body(__('All books must have the same currency.'))
                ->danger()
                ->send();

            $this->halt();
        }

        $this->itemsData = $data['items'] ?? [];
        unset($data['items']);
        return $data;
    }

    protected function afterCreate(): void
    {
        foreach ($this->itemsData as $item) {
            $this->record->items()->create($item);
        }

        // Increase stock on create
        $this->record->increaseStock();
    }
}