<?php

namespace App\Models;

use App\Events\NotificationCreated;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Throwable;

class AppNotification extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'action_url',
        'read_at',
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

    public static function notifyUser(
        ?string $userId,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): ?self {
        if (! $userId) {
            return null;
        }

        $notification = self::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
        ]);

        try {
            event(new NotificationCreated($notification));
        } catch (Throwable $exception) {
            Log::warning('Gagal mengirim siaran notifikasi realtime.', [
                'notification_id' => $notification->id,
                'error' => $exception->getMessage(),
            ]);
        }

        return $notification;
    }
}
