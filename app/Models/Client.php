<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\ClientType;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    // The id is the client's code (كود الموزع) from "بيانات العملاء بعد التعديل.xls".
    protected $fillable = [
        'name',
        'type',
        'phone',
        'fax',
        'address',
        'email',
        'is_local', // الموزع محلى
        'payment_method_id',
    ];

    protected $casts = [
        'type' => ClientType::class,
        'is_local' => 'boolean',
    ];

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function bookOrders(): HasMany
    {
        return $this->hasMany(BookOrder::class);
    }

    public function accountStatements(): HasMany
    {
        return $this->hasMany(AccountStatement::class);
    }

    /** Has invoices, quotations, book orders or payments — the database then blocks deleting it. */
    public function isInUse(): bool
    {
        return $this->invoices()->exists() || $this->quotations()->exists()
            || $this->bookOrders()->exists() || $this->accountStatements()->exists();
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}
