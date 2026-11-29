<?php

namespace App\Models;

use App\Enums\ReminderMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

class Product extends Model
{
    protected $fillable = [
        'name', 'expires_on', 'category_id', 'location_id', 'quantity', 'notes',
        'consumed_at', 'reminder_mode',
    ];

    /** In-memory defaults mirroring the column defaults, so a just-created model is usable (observers run before a refresh). */
    protected $attributes = [
        'reminder_mode' => 'default',
        'quantity' => 1,
    ];

    /** Days ahead that count as "expiring soon". */
    public const SOON_DAYS = 7;

    protected function casts(): array
    {
        return [
            'expires_on' => 'date',
            'consumed_at' => 'datetime',
            'quantity' => 'integer',
            'reminder_mode' => ReminderMode::class,
            'scheduled_notification_keys' => 'array',
            'notification_scheduled_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /** Rules chosen for this product (used when reminder_mode = custom). */
    public function reminderRules(): BelongsToMany
    {
        return $this->belongsToMany(ReminderRule::class, 'product_reminder_rule');
    }

    /** Not yet used up / thrown away. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('consumed_at');
    }

    public function isConsumed(): bool
    {
        return $this->consumed_at !== null;
    }

    /** Whole days from today until expiry (negative once expired). */
    public function daysUntilExpiry(?Carbon $today = null): int
    {
        $today ??= today();

        return (int) $today->startOfDay()->diffInDays($this->expires_on->copy()->startOfDay(), false);
    }

    /** expired | soon | ok */
    public function expiryStatus(): string
    {
        $days = $this->daysUntilExpiry();

        return match (true) {
            $days < 0 => 'expired',
            $days <= self::SOON_DAYS => 'soon',
            default => 'ok',
        };
    }

    public function expiryLabel(): string
    {
        $days = $this->daysUntilExpiry();

        return match (true) {
            $days < -1 => 'Expired '.abs($days).' days ago',
            $days === -1 => 'Expired yesterday',
            $days === 0 => 'Expires today',
            $days === 1 => 'Expires tomorrow',
            default => "In {$days} days",
        };
    }
}
