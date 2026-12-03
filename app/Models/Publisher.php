<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Publisher extends Model
{
    // The id is the publisher's code (الكود) from "بيانات المجموعة الاولى.xls".
    protected $fillable = [
        'name',
        'description', // الوصف
    ];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /** Has books — the database then blocks deleting it. */
    public function isInUse(): bool
    {
        return $this->books()->exists();
    }
}
