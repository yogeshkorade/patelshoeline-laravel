<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $fillable = [
        'user_id', 'audience', 'type', 'title', 'message', 'link', 'read_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at');
    }

    public static function notifyAdmin(string $title, ?string $message = null, ?string $link = null, string $type = 'order'): void
    {
        static::create([
            'user_id' => null,
            'audience' => 'admin',
            'type' => $type,
            'title' => $title,
            'message' => static::stripAmounts($message),
            'link' => $link,
        ]);
    }

    public static function notifyUser(int $userId, string $title, ?string $message = null, ?string $link = null, string $type = 'order'): void
    {
        static::create([
            'user_id' => $userId,
            'audience' => 'user',
            'type' => $type,
            'title' => $title,
            'message' => static::stripAmounts($message),
            'link' => $link,
        ]);
    }

    /** Remove currency/total fragments from notification copy. */
    public static function stripAmounts(?string $message): ?string
    {
        if ($message === null || $message === '') {
            return $message;
        }

        $clean = preg_replace('/\s*[·|•|\-–—]?\s*(?:₹|Rs\.?|INR)\s*[\d,]+(?:\.\d+)?/iu', '', $message) ?? $message;
        $clean = preg_replace('/\s*(?:total|amount)\s*[:=]?\s*(?:₹|Rs\.?|INR)?\s*[\d,]+(?:\.\d+)?/iu', '', $clean) ?? $clean;
        $clean = preg_replace('/\s{2,}/', ' ', trim($clean)) ?? trim($clean);

        return $clean !== '' ? $clean : null;
    }
}
