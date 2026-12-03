<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * The company's own details (single row), edited from "Company Settings" in the
 * admin panel and read by the PDFs, printed reports and the website.
 *
 * Use CompanySetting::current() to read them; it is cached and refreshed on save.
 */
class CompanySetting extends Model
{
    private const CACHE_KEY = 'company_settings';

    protected $fillable = [
        'name',
        'address',
        'phone',
        'fax',
        'email',
        'website',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** The company details (an unsaved default if the row is missing). */
    public static function current(): self
    {
        try {
            // Cache the plain values: the cache doesn't restore model objects.
            $attributes = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->first()?->getAttributes());
        } catch (\Illuminate\Database\QueryException) {
            $attributes = null; // table not migrated yet: don't break the website or PDFs
        }

        return $attributes
            ? (new static)->newFromBuilder($attributes)
            : new static(['name' => config('app.name')]);
    }

    /** Address on one line (its lines joined with " - "), for footers. */
    public function addressLine(): ?string
    {
        $lines = array_filter(array_map('trim', preg_split('/\R/u', (string) $this->address)));

        return $lines ? implode(' - ', $lines) : null;
    }

    /**
     * The filled-in contact details as label => value, in print order.
     *
     * @return array<string, string>
     */
    public function contactLines(): array
    {
        return array_filter([
            'Address' => $this->addressLine(),
            'Phone' => $this->phone,
            'Fax' => $this->fax,
            'Email' => $this->email,
            'Website' => $this->website,
        ], fn ($value) => filled($value));
    }
}
