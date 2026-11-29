<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Currency extends Model
{
    protected $fillable = [
        'name',
        'code',
    ];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    public function accountStatements(): HasMany
    {
        return $this->hasMany(AccountStatement::class);
    }

    /** A currency used by books or payments can't be deleted (the database blocks it). */
    public function isInUse(): bool
    {
        return $this->books()->exists() || $this->accountStatements()->exists();
    }
}
