<?php

namespace Tests\Feature;

use App\Enums\ReminderMode;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ReminderRule;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ExpirySchedulerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-29 12:00:00');
    }

    public function test_default_mode_schedules_one_alarm_per_default_rule(): void
    {
        $fridge = Location::create(['name' => 'Fridge']);
        $product = Product::create(['name' => 'Milk', 'expires_on' => '2026-12-10', 'location_id' => $fridge->id]);

        $this->assertCount(2, $this->scheduler->scheduled);

        $at = collect($this->scheduler->scheduled)->pluck('at')->sort()->values()->all();
        $this->assertSame([
            Carbon::parse('2026-12-03 09:00:00', 'UTC')->timestamp, // 1 week before
            Carbon::parse('2026-12-09 09:00:00', 'UTC')->timestamp, // 1 day before
        ], $at);

        $titles = collect($this->scheduler->scheduled)->pluck('title')->unique()->all();
        $this->assertSame(['Milk expires in 7 days', 'Milk expires tomorrow'], collect($this->scheduler->scheduled)->sortBy('at')->pluck('title')->all());
        $this->assertCount(2, $titles);
        $this->assertStringContainsString('Fridge', $this->scheduler->scheduled[0]['body']);

        $product->refresh();
        $this->assertCount(2, $product->scheduled_notification_keys);
        $this->assertNotNull($product->notification_scheduled_at);
    }

    public function test_times_follow_the_device_timezone(): void
    {
        Setting::put('device_timezone', 'Europe/Athens'); // UTC+2 in winter

        Product::create(['name' => 'Milk', 'expires_on' => '2026-12-10']);

        $this->assertSame(
            Carbon::parse('2026-12-09 07:00:00', 'UTC')->timestamp,
            collect($this->scheduler->scheduled)->max('at'),
        );
    }

    public function test_past_reminders_are_skipped(): void
    {
        // Expires in 3 days: the "1 week before" reminder is already in the past.
        Product::create(['name' => 'Milk', 'expires_on' => '2026-12-02']);

        $this->assertCount(1, $this->scheduler->scheduled);
        $this->assertSame(Carbon::parse('2026-12-01 09:00:00', 'UTC')->timestamp, $this->scheduler->scheduled[0]['at']);
    }

    public function test_off_mode_schedules_nothing(): void
    {
        $product = Product::create(['name' => 'Milk', 'expires_on' => '2026-12-10', 'reminder_mode' => 'off']);

        $this->assertSame([], $this->scheduler->scheduled);
        $this->assertNull($product->fresh()->scheduled_notification_keys);
    }

    public function test_custom_mode_uses_only_the_chosen_rules(): void
    {
        $rule = ReminderRule::create(['name' => '3 days', 'days_before' => 3, 'time' => '18:30', 'is_default' => false]);
        $rule->notifications()->attach(Notification::first());

        $product = Product::create(['name' => 'Milk', 'expires_on' => '2026-12-10', 'reminder_mode' => 'custom']);
        $product->reminderRules()->sync([$rule->id]);
        $this->scheduler->reset();

        $this->scheduler->rescheduleFor($product->fresh());

        $this->assertCount(1, $this->scheduler->scheduled);
        $this->assertSame(Carbon::parse('2026-12-07 18:30:00', 'UTC')->timestamp, $this->scheduler->scheduled[0]['at']);
    }

    public function test_disabled_and_message_less_rules_are_ignored(): void
    {
        ReminderRule::query()->update(['enabled' => false]);
        Product::create(['name' => 'Milk', 'expires_on' => '2026-12-10']);
        $this->assertSame([], $this->scheduler->scheduled);

        ReminderRule::query()->update(['enabled' => true]);
        Notification::query()->delete();
        $this->scheduler->reset();
        Product::create(['name' => 'Bread', 'expires_on' => '2026-12-10']);
        $this->assertSame([], $this->scheduler->scheduled);
    }

    public function test_changing_the_date_reschedules_and_cancels_old_alarms(): void
    {
        $product = Product::create(['name' => 'Milk', 'expires_on' => '2026-12-10']);
        $oldKeys = $product->fresh()->scheduled_notification_keys;
        $this->scheduler->reset();

        $product->update(['expires_on' => '2026-12-20']);

        $this->assertEqualsCanonicalizing($oldKeys, $this->scheduler->cancelled);
        $this->assertCount(2, $this->scheduler->scheduled);
    }

    public function test_consuming_cancels_reminders(): void
    {
        $product = Product::create(['name' => 'Milk', 'expires_on' => '2026-12-10']);
        $this->scheduler->reset();

        $product->update(['consumed_at' => now()]);

        $this->assertCount(2, $this->scheduler->cancelled);
        $this->assertSame([], $this->scheduler->scheduled);
        $this->assertNull($product->fresh()->scheduled_notification_keys);
    }

    public function test_deleting_cancels_reminders_without_reinserting_the_row(): void
    {
        $product = Product::create(['name' => 'Milk', 'expires_on' => '2026-12-10']);
        $this->scheduler->reset();

        $product->delete();

        $this->assertCount(2, $this->scheduler->cancelled);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_reschedule_all_recovers_active_products_only(): void
    {
        Product::create(['name' => 'Milk', 'expires_on' => '2026-12-10']);
        Product::create(['name' => 'Eaten', 'expires_on' => '2026-12-10', 'consumed_at' => now()]);
        $this->scheduler->reset();

        $this->assertSame(1, $this->scheduler->rescheduleAll());
        $this->assertCount(2, $this->scheduler->scheduled);
    }

    public function test_reminder_mode_is_cast_to_the_enum(): void
    {
        $this->assertSame(ReminderMode::Default, Product::create(['name' => 'A', 'expires_on' => '2026-12-10'])->fresh()->reminder_mode);
    }
}
