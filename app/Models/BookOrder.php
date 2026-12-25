<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * A client's book order: books and quantities (no prices), with an optional
 * attached file kept on the private "local" disk.
 */
class BookOrder extends Model
{
    /** Disk and folder for attachments (storage/app/private/book-orders — not web-accessible). */
    public const ATTACHMENT_DISK = 'local';

    public const ATTACHMENT_DIRECTORY = 'book-orders';

    protected $fillable = [
        'order_number',
        'client_id',
        'date',
        'notes',
        'attachment_path',
        'attachment_name',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    protected static function booted(): void
    {
        // Remove the old file when the attachment is replaced or cleared, and when the order is deleted.
        static::updated(function (BookOrder $order) {
            $old = $order->getOriginal('attachment_path');
            if ($order->wasChanged('attachment_path') && $old) {
                Storage::disk(self::ATTACHMENT_DISK)->delete($old);
            }
        });

        static::deleted(function (BookOrder $order) {
            if ($order->attachment_path) {
                Storage::disk(self::ATTACHMENT_DISK)->delete($order->attachment_path);
            }
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookOrderItem::class);
    }

    public function hasAttachment(): bool
    {
        return filled($this->attachment_path)
            && Storage::disk(self::ATTACHMENT_DISK)->exists($this->attachment_path);
    }

    /** File name to offer when downloading the attachment. */
    public function attachmentDownloadName(): string
    {
        return $this->attachment_name ?: basename((string) $this->attachment_path);
    }

    public static function generateNumber(): string
    {
        $latest = static::latest('id')->value('order_number');
        $number = $latest ? ((int) substr($latest, 4)) + 1 : 1;

        return 'BOR-'.str_pad((string) $number, 5, '0', STR_PAD_LEFT);
    }
}
