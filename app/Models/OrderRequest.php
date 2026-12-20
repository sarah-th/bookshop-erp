<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * An order request to a supplier (like a quotation, without a status).
 * A purchase invoice can optionally be created from it.
 */
class OrderRequest extends Model
{
    protected $fillable = [
        'order_number',
        'supplier_id',
        'date',
        'valid_until',
        'subtotal',
        'general_discount',
        'general_discount_amount',
        'total',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'valid_until' => 'date',
        'subtotal' => 'decimal:2',
        'general_discount' => 'decimal:2',
        'general_discount_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderRequestItem::class);
    }

    /** The purchase invoice created from this order request, if any. */
    public function purchaseInvoice(): HasOne
    {
        return $this->hasOne(PurchaseInvoice::class);
    }

    public static function generateNumber(): string
    {
        $latest = static::latest('id')->value('order_number');
        $number = $latest ? ((int) substr($latest, 4)) + 1 : 1;

        return 'ORQ-'.str_pad((string) $number, 5, '0', STR_PAD_LEFT);
    }
}
