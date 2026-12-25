<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookOrderItem extends Model
{
    protected $fillable = [
        'book_order_id',
        'book_id',
        'quantity',
    ];

    public function bookOrder(): BelongsTo
    {
        return $this->belongsTo(BookOrder::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
