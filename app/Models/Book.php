<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = [
        'name',
        'isbn',
        'supplier_id',
        'publisher_id',
        'book_level_id',
        'book_category_id',
        'current_quantity',
        'last_purchase',
        'last_sell',
        'cost',
        'currency_id',
    ];

    protected $casts = [
        'last_purchase' => 'date',
        'last_sell' => 'date',
        'cost' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function quotationItems(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function purchaseInvoiceItems(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceItem::class);
    }

    public function orderRequestItems(): HasMany
    {
        return $this->hasMany(OrderRequestItem::class);
    }

    public function bookOrderItems(): HasMany
    {
        return $this->hasMany(BookOrderItem::class);
    }

    /**
     * Used on an order request, quotation, invoice or purchase invoice. Such a book
     * can't be deleted: it would remove those document lines (or the database refuses).
     */
    public function isInUse(): bool
    {
        return $this->orderRequestItems()->exists() || $this->quotationItems()->exists()
            || $this->invoiceItems()->exists() || $this->purchaseInvoiceItems()->exists()
            || $this->bookOrderItems()->exists();
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    /** The book's category (COURSE BOOK, GRAMMAR, …). */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BookCategory::class, 'book_category_id');
    }

    /** The book's level / stage (K G, PRIMARY, …). */
    public function level(): BelongsTo
    {
        return $this->belongsTo(BookLevel::class, 'book_level_id');
    }
}
