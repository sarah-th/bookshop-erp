<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A book category (COURSE BOOK, GRAMMAR, READERS, …), managed in the admin panel.
 *
 * Columns follow the source sheet: the id is the code (الكود, e.g. 1 = COURSE BOOK),
 * name (الاسم, English) and description (الوصف, Arabic). "label" is the name to show in the
 * current language.
 */
class BookCategory extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    /** Arabic description when the interface is Arabic (and one is set), otherwise the name. */
    protected function label(): Attribute
    {
        return Attribute::get(fn () => app()->getLocale() === 'ar' && filled($this->description) ? $this->description : $this->name);
    }

    /** id => label, ordered by code (id), for select fields and filters. */
    public static function options(): array
    {
        return static::query()->orderBy('id')->get()->pluck('label', 'id')->all();
    }

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /** Used by any book — the database then blocks deleting it. */
    public function isInUse(): bool
    {
        return $this->books()->exists();
    }
}
