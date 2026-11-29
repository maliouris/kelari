<?php

namespace App\Services;

use App\Enums\ReminderMode;
use App\Models\Product;
use App\Models\ReminderRule;
use App\Models\Setting;
use Ikromjon\LocalNotifications\Facades\LocalNotifications;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Single chokepoint for on-device expiry reminders. Every alarm is one-shot:
 * `expires_on - days_before` at the rule's local time, converted to a UTC instant.
 *
 * All plugin calls go through dispatchSchedule()/dispatchCancel(), guarded so they
 * are no-ops on the web and in tests (and overridable as test seams).
 */
class ExpiryScheduler
{
    public const TIMEZONE_SETTING = 'device_timezone';

    /** Schedules the product's reminders; returns true if at least one was scheduled. */
    public function scheduleFor(Product $product): bool
    {
        $keys = [];

        foreach ($this->payloadsFor($product) as $payload) {
            $this->dispatchSchedule($payload);
            $keys[] = $payload['id'];
        }

        if ($keys === []) {
            $this->clearBookkeeping($product);

            return false;
        }

        $product->notification_scheduled_at = now();
        $product->scheduled_notification_keys = $keys;
        $this->saveBookkeeping($product);

        return true;
    }

    public function cancelFor(Product $product): void
    {
        foreach ($product->scheduled_notification_keys ?? [] as $key) {
            $this->dispatchCancel($key);
        }

        $this->clearBookkeeping($product);
    }

    public function rescheduleFor(Product $product): void
    {
        $this->cancelFor($product);
        $this->scheduleFor($product);
    }

    public function rescheduleAll(): int
    {
        $count = 0;

        Product::query()->with(['location', 'reminderRules.notifications'])->each(function (Product $product) use (&$count) {
            $this->cancelFor($product);

            if (! $product->isConsumed() && $this->scheduleFor($product)) {
                $count++;
            }
        });

        return $count;
    }

    /** Reschedule every active product affected by a rule or message edit. */
    public function rescheduleProducts(iterable $products): void
    {
        foreach ($products as $product) {
            $this->rescheduleFor($product);
        }
    }

    /**
     * @return Collection<int, ReminderRule>
     */
    public function rulesFor(Product $product): Collection
    {
        return match ($product->reminder_mode) {
            ReminderMode::Off => collect(),
            ReminderMode::Custom => $product->reminderRules()->where('enabled', true)->with('notifications')->get(),
            ReminderMode::Default => ReminderRule::query()->where('is_default', true)->where('enabled', true)->with('notifications')->get(),
        };
    }

    public function deviceTimezone(): string
    {
        $tz = Setting::get(self::TIMEZONE_SETTING);

        return $tz && in_array($tz, timezone_identifiers_list(), true) ? $tz : 'UTC';
    }

    /**
     * @return array<int, array{id: string, title: string, body: string, at: int, data: array{product_id: int}}>
     */
    public function payloadsFor(Product $product): array
    {
        if ($product->isConsumed() || $product->reminder_mode === ReminderMode::Off) {
            return [];
        }

        $product->loadMissing('location');
        $tz = $this->deviceTimezone();
        $payloads = [];

        foreach ($this->rulesFor($product) as $rule) {
            $at = $this->fireAt($product, $rule, $tz);

            if ($at === null) {
                continue;
            }

            foreach ($rule->notifications as $notification) {
                $payloads[] = [
                    'id' => "product-{$product->id}-rule-{$rule->id}-notif-{$notification->id}",
                    'title' => $this->applyPlaceholders($notification->title, $product, $rule),
                    'body' => blank($notification->description) ? '' : $this->applyPlaceholders($notification->description, $product, $rule),
                    'at' => $at->timestamp,
                    'data' => ['product_id' => $product->id],
                ];
            }
        }

        return $payloads;
    }

    /**
     * When the rule should fire for the product, or null if that moment has passed.
     * A reminder on the expiry day itself that is already past today is skipped like any other.
     */
    public function fireAt(Product $product, ReminderRule $rule, string $tz): ?Carbon
    {
        [$hour, $minute] = array_map('intval', explode(':', $rule->time.':0'));

        $at = Carbon::parse($product->expires_on->toDateString(), $tz)
            ->subDays($rule->days_before)
            ->setTime($hour, $minute)
            ->utc();

        return $at->isFuture() ? $at : null;
    }

    public function applyPlaceholders(string $text, Product $product, ReminderRule $rule): string
    {
        $when = match ($rule->days_before) {
            0 => 'today',
            1 => 'tomorrow',
            default => "in {$rule->days_before} days",
        };

        return strtr($text, [
            '#{product}' => $product->name,
            '#{location}' => $product->location?->name ?? 'your storage',
            '#{days}' => (string) $rule->days_before,
            '#{when}' => $when,
        ]);
    }

    private function clearBookkeeping(Product $product): void
    {
        $product->notification_scheduled_at = null;
        $product->scheduled_notification_keys = null;
        $this->saveBookkeeping($product);
    }

    /** When cancelling because the product was deleted, saving would re-insert the row. */
    private function saveBookkeeping(Product $product): void
    {
        if ($product->exists) {
            $product->saveQuietly();
        }
    }

    /** @param  array<string, mixed>  $payload */
    protected function dispatchSchedule(array $payload): void
    {
        if (function_exists('nativephp_call') && class_exists(LocalNotifications::class)) {
            LocalNotifications::schedule($payload);
        }
    }

    protected function dispatchCancel(string $key): void
    {
        if (function_exists('nativephp_call') && class_exists(LocalNotifications::class)) {
            LocalNotifications::cancel($key);
        }
    }
}
