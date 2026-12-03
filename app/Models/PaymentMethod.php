<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A way of paying (cash, credit, bank transfer, cheque, …), managed in the
 * admin panel. Clients and suppliers have a preferred method; every payment
 * (account statement) records the method used.
 *
 * The id is the method's code (الكود, e.g. 1 = Cash), "grace_days" is the
 * payment grace period in days (المهلة بالايام), and "label" is the name in the
 * current language.
 */
class PaymentMethod extends Model
{
    /** Id (code) of the method new clients and suppliers get by default: Cash. */
    public const DEFAULT_ID = 1;


    protected $fillable = [
        'name',
        'name_ar',
        'grace_days',
        'is_active',
    ];

    protected $casts = [
        'grace_days' => 'integer',
        'is_active' => 'boolean',
    ];

    /** Name in the current language (Arabic name when the interface is Arabic and one is set). */
    protected function label(): Attribute
    {
        return Attribute::get(fn () => app()->getLocale() === 'ar' && filled($this->name_ar) ? $this->name_ar : $this->name);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** id => label, for select fields and filters. Active methods only, unless $includeId is inactive. */
    public static function options(?int $includeId = null): array
    {
        return static::query()
            ->where(fn ($q) => $q->where('is_active', true)->when($includeId, fn ($q) => $q->orWhere('id', $includeId)))
            ->orderBy('id')
            ->get()
            ->pluck('label', 'id')
            ->all();
    }

    public static function defaultId(): ?int
    {
        return static::whereKey(self::DEFAULT_ID)->value('id');
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class);
    }

    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class);
    }

    public function accountStatements(): HasMany
    {
        return $this->hasMany(AccountStatement::class);
    }

    /** Used by a client, supplier or payment — the database then blocks deleting it. */
    public function isInUse(): bool
    {
        return $this->clients()->exists() || $this->suppliers()->exists() || $this->accountStatements()->exists();
    }
}
