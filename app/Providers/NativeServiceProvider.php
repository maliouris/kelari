<?php

namespace App\Providers;

use App\Services\ExpiryScheduler;
use Ikromjon\LocalNotifications\LocalNotificationsServiceProvider;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class NativeServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if (! function_exists('nativephp_call') || ! class_exists('Ikromjon\LocalNotifications\Facades\LocalNotifications')) {
            return;
        }

        // Recover OS alarms cleared by a reboot: resync once per session (5-minute TTL).
        // Best effort: the cache/products tables may not exist yet (e.g. while migrating).
        try {
            if (! Cache::has('notifications_resynced_at')) {
                $this->app->make(ExpiryScheduler::class)->rescheduleAll();

                Cache::put('notifications_resynced_at', now(), 300);
            }
        } catch (QueryException) {
            // Database not ready yet; the next boot will resync.
        }
    }

    /**
     * The NativePHP plugins to enable (only these are compiled into native builds).
     *
     * @return array<int, class-string<ServiceProvider>>
     */
    public function plugins(): array
    {
        return [
            LocalNotificationsServiceProvider::class,
        ];
    }
}
