<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A reusable reminder message. Rules attach messages; placeholders:
 * #{product}, #{location}, #{days}, #{when}.
 * (Name collides with Illuminate\Notifications\Notification only in imports.)
 */
class Notification extends Model
{
    protected $fillable = ['title', 'description'];

    public function reminderRules(): BelongsToMany
    {
        return $this->belongsToMany(ReminderRule::class, 'notification_reminder_rule');
    }
}
