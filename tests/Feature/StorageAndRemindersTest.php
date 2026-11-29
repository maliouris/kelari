<?php

namespace Tests\Feature;

use App\Livewire\Pages\Reminder\Index as Reminders;
use App\Livewire\Pages\Storage\Index as Storage;
use App\Models\Category;
use App\Models\Location;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ReminderRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StorageAndRemindersTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_and_locations_can_be_added_renamed_and_must_be_unique(): void
    {
        Livewire::test(Storage::class)
            ->set('newCategory', 'Dairy')->call('addCategory')->assertHasNoErrors()
            ->set('newCategory', 'dairy')->call('addCategory')->assertHasErrors('newCategory')
            ->set('newLocation', 'Fridge')->call('addLocation')->assertHasNoErrors();

        $location = Location::first();

        Livewire::test(Storage::class)
            ->call('openEdit', 'location', $location->id)
            ->set('editName', 'Big fridge')
            ->call('saveEdit')->assertHasNoErrors();

        $this->assertSame('Big fridge', $location->fresh()->name);
    }

    public function test_deleting_a_category_or_location_keeps_the_products(): void
    {
        $category = Category::create(['name' => 'Dairy']);
        $location = Location::create(['name' => 'Fridge']);
        $product = Product::create(['name' => 'Milk', 'expires_on' => now()->addDays(10), 'category_id' => $category->id, 'location_id' => $location->id]);

        Livewire::test(Storage::class)
            ->call('promptDelete', 'category', $category->id)->call('confirmDelete')
            ->call('promptDelete', 'location', $location->id)->call('confirmDelete');

        $product->refresh();
        $this->assertNull($product->category_id);
        $this->assertNull($product->location_id);
    }

    public function test_renaming_a_location_reschedules_its_products(): void
    {
        $location = Location::create(['name' => 'Fridge']);
        Product::create(['name' => 'Milk', 'expires_on' => now()->addDays(10), 'location_id' => $location->id]);
        $this->scheduler->reset();

        Livewire::test(Storage::class)
            ->call('openEdit', 'location', $location->id)
            ->set('editName', 'Freezer')
            ->call('saveEdit');

        $this->assertNotEmpty($this->scheduler->scheduled);
        $this->assertStringContainsString('Freezer', $this->scheduler->scheduled[0]['body']);
    }

    public function test_saving_a_rule_reschedules_default_products(): void
    {
        Product::create(['name' => 'Milk', 'expires_on' => now()->addDays(30)]);
        $rule = ReminderRule::where('days_before', 1)->first();
        $this->scheduler->reset();

        Livewire::test(Reminders::class)
            ->call('openRule', $rule->id)
            ->set('daysBefore', 2)
            ->call('saveRule')->assertHasNoErrors();

        $this->assertSame(2, $rule->fresh()->days_before);
        $this->assertNotEmpty($this->scheduler->cancelled);
        $this->assertCount(2, $this->scheduler->scheduled);
    }

    public function test_a_new_rule_can_create_its_message_inline(): void
    {
        Livewire::test(Reminders::class)
            ->call('openRule')
            ->set('ruleName', 'On the day')
            ->set('daysBefore', 0)
            ->set('messageIds', [])
            ->set('newMessageTitle', 'Last day for #{product}!')
            ->call('saveRule')->assertHasNoErrors();

        $rule = ReminderRule::where('name', 'On the day')->first();
        $this->assertSame(['Last day for #{product}!'], $rule->notifications->pluck('title')->all());
    }

    public function test_editing_and_deleting_a_message_reschedules_affected_products(): void
    {
        Product::create(['name' => 'Milk', 'expires_on' => now()->addDays(30)]);
        $message = Notification::first();
        $this->scheduler->reset();

        Livewire::test(Reminders::class)
            ->call('openMessage', $message->id)
            ->set('messageTitle', 'Heads up: #{product}')
            ->call('saveMessage');
        $this->assertSame('Heads up: Milk', $this->scheduler->scheduled[0]['title']);

        $this->scheduler->reset();
        Livewire::test(Reminders::class)
            ->call('openMessage', $message->id)->call('promptDeleteMessage')->call('confirmDeleteMessage');

        $this->assertSame(0, Notification::count());
        $this->assertSame([], $this->scheduler->scheduled);
        $this->assertNull(Product::first()->scheduled_notification_keys);
    }

    public function test_deleting_a_rule_cancels_its_alarms(): void
    {
        $product = Product::create(['name' => 'Milk', 'expires_on' => now()->addDays(30)]);
        $rule = ReminderRule::where('days_before', 1)->first();
        $this->scheduler->reset();

        Livewire::test(Reminders::class)->set('ruleId', $rule->id)->call('confirmDeleteRule');

        $this->assertModelMissing($rule);
        $this->assertCount(1, $product->fresh()->scheduled_notification_keys);
    }
}
