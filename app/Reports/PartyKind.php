<?php

namespace App\Reports;

use App\Enums\StatementType;
use App\Models\AccountStatement;
use App\Models\Client;
use App\Models\Currency;
use App\Models\Invoice;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;

/**
 * Suppliers and clients have the same kind of account: invoices raise the
 * balance, payments lower it. This enum holds what differs between the two.
 *
 * An invoice's currency is the currency of its books (the forms make every book
 * on an invoice share one currency). Payments carry their own currency.
 */
enum PartyKind: string
{
    case Supplier = 'supplier';
    case Client = 'client';

    /** @return class-string<Supplier|Client> */
    public function partyModel(): string
    {
        return match ($this) {
            self::Supplier => Supplier::class,
            self::Client => Client::class,
        };
    }

    /** Foreign key to the party on the invoices and account_statements tables. */
    public function key(): string
    {
        return match ($this) {
            self::Supplier => 'supplier_id',
            self::Client => 'client_id',
        };
    }

    /** Invoices in the given currency (purchase invoices for suppliers, sales invoices for clients). */
    public function documents(Currency $currency): Builder
    {
        $model = match ($this) {
            self::Supplier => PurchaseInvoice::class,
            self::Client => Invoice::class,
        };

        return $model::query()->whereHas('items.book', fn ($q) => $q->where('currency_id', $currency->id));
    }

    /** Payments in the given currency (paid to suppliers, received from clients). */
    public function payments(Currency $currency): Builder
    {
        return AccountStatement::query()
            ->where('type', match ($this) {
                self::Supplier => StatementType::SUPPLIER->value,
                self::Client => StatementType::CLIENT->value,
            })
            ->where('currency_id', $currency->id)
            ->whereNotNull($this->key());
    }

    /** Translated label. Keys: party, party_id, party_name, parties, documents, payments, balance, document, summary_title, detail_title */
    public function label(string $key): string
    {
        $labels = match ($this) {
            self::Supplier => [
                'party' => 'Supplier',
                'party_id' => 'Supplier ID',
                'party_name' => 'Supplier Name',
                'parties' => 'Suppliers',
                'documents' => 'Credit (له)',
                'payments' => 'Debit (منه)',
                'balance' => 'To Be Paid',
                'document' => 'Purchase Invoice',
                'summary_title' => 'Suppliers Statement Summary',
                'detail_title' => 'Supplier Detailed Statement',
            ],
            self::Client => [
                'party' => 'Client',
                'party_id' => 'Client ID',
                'party_name' => 'Client Name',
                'parties' => 'Clients',
                'documents' => 'Debit (عليه)',
                'payments' => 'Credit (منه)',
                'balance' => 'To Be Collected',
                'document' => 'Sales Invoice',
                'summary_title' => 'Clients Statement Summary',
                'detail_title' => 'Client Detailed Statement',
            ],
        };

        return __($labels[$key]);
    }
}
