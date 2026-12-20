<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    // The id is the supplier's code (كود المورد) from "بيانات الموردين.xls".
    protected $fillable = [
        'name',
        'phone',
        'fax',
        'address',
        'email',
        'is_local', // المورد محلى
        'payment_method_id',
    ];

    protected $casts = [
        'is_local' => 'boolean',
    ];


    public static function getModelLabel(): string
    {
        return __('Supplier');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Suppliers');
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function purchaseInvoices(): HasMany
    {
        return $this->hasMany(PurchaseInvoice::class);
    }

    public function orderRequests(): HasMany
    {
        return $this->hasMany(OrderRequest::class);
    }

    public function accountStatements(): HasMany
    {
        return $this->hasMany(AccountStatement::class);
    }

    /** Has books, order requests, purchase invoices or payments — the database then blocks deleting it. */
    public function isInUse(): bool
    {
        return $this->books()->exists() || $this->orderRequests()->exists()
            || $this->purchaseInvoices()->exists() || $this->accountStatements()->exists();
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}
