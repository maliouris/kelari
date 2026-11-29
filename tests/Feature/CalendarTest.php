<?php

namespace Tests\Feature;

use App\Livewire\Pages\Calendar\Index;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_include_expiry_days_and_upcoming_reminders_in_range(): void
    {
        Carbon::setTestNow('2026-11-29 12:00:00');
        $milk = Product::create(['name' => 'Milk', 'expires_on' => '2026-12-10']);
        Product::create(['name' => 'Beans', 'expires_on' => '2027-06-01']);
        Product::create(['name' => 'Eaten', 'expires_on' => '2026-12-10', 'consumed_at' => now()]);

        $events = collect(Livewire::test(Index::class)->instance()->getEvents('2026-12-01', '2026-12-31', 'UTC'));

        $this->assertSame(['product-'.$milk->id], $events->where('calendarId', 'soon')->pluck('id')->merge($events->where('calendarId', 'ok')->pluck('id'))->all());
        $this->assertEqualsCanonicalizing(['2026-12-03', '2026-12-09'], $events->where('calendarId', 'reminder')->pluck('start')->all());
        $this->assertSame('2026-12-10', $events->firstWhere('id', 'product-'.$milk->id)['start']);
        $this->assertNull($events->firstWhere('title', 'Beans'));
    }

    public function test_tapping_an_event_opens_the_sheet(): void
    {
        $product = Product::create(['name' => 'Milk', 'expires_on' => now()->addDays(3)]);

        Livewire::test(Index::class)
            ->call('showEvent', "reminder-{$product->id}-1")
            ->assertSet('showSheet', true)
            ->assertSee('Open product');
    }
}
