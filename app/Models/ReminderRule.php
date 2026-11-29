<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ReminderRule extends Model
{
    protected $fillable = ['name', 'days_before', 'time', 'is_default', 'enabled'];

    protected function casts(): array
    {
        return [
            'days_before' => 'integer',
            'is_default' => 'boolean',
            'enabled' => 'boolean',
        ];
    }

    public function notifications(): BelongsToMany
    {
        return $this->belongsToMany(Notification::class, 'notification_reminder_rule');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_reminder_rule');
    }

    /** Products whose reminders depend on this rule (default-mode ones if it is a default rule). */
    public function affectedProducts()
    {
        return Product::query()
            ->active()
            ->where(function ($query) {
                $query->whereHas('reminderRules', fn ($q) => $q->whereKey($this->id));

                if ($this->is_default) {
                    $query->orWhere('reminder_mode', 'default');
                }
            })
            ->get();
    }

    public function whenLabel(): string
    {
        return match ($this->days_before) {
            0 => 'On the day',
            1 => '1 day before',
            default => "{$this->days_before} days before",
        };
    }
}
