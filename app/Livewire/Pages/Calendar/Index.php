<?php

namespace App\Livewire\Pages\Calendar;

use App\Models\Product;
use App\Services\ExpiryScheduler;
use Illuminate\Support\Carbon;
use Livewire\Component;

/**
 * Month/list calendar of expiry dates plus upcoming reminder days (Schedule-X).
 */
class Index extends Component
{
    public bool $showSheet = false;

    public ?int $selectedProductId = null;

    /** Per-status colours for Schedule-X (`calendarId` on each event). */
    public function calendars(): array
    {
        $colour = fn (string $main, string $container, string $on) => [
            'colorName' => $main,
            'lightColors' => ['main' => $main, 'container' => $container, 'onContainer' => $on],
            'darkColors' => ['main' => $main, 'container' => $on, 'onContainer' => $container],
        ];

        return [
            'expired' => $colour('#d9604f', '#fbe3df', '#5a1a12'),
            'soon' => $colour('#d99a1f', '#fbefd2', '#4a3204'),
            'ok' => $colour('#3f8f5f', '#dff1e6', '#0f3a20'),
            'reminder' => $colour('#5b8def', '#e1eafd', '#13306b'),
        ];
    }

    /**
     * Events for the visible range. All-day events: start/end are plain dates.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getEvents(string $from, string $to, ?string $timezone = null): array
    {
        $scheduler = app(ExpiryScheduler::class);
        $tz = $timezone && in_array($timezone, timezone_identifiers_list(), true) ? $timezone : $scheduler->deviceTimezone();
        $start = Carbon::parse($from, $tz)->startOfDay();
        $end = Carbon::parse($to, $tz)->endOfDay();

        $events = [];

        Product::query()->active()->with('location')->orderBy('expires_on')->get()
            ->each(function (Product $product) use (&$events, $scheduler, $tz, $start, $end) {
                if ($product->expires_on->between($start->copy()->startOfDay(), $end)) {
                    $events[] = [
                        'id' => "product-{$product->id}",
                        'title' => $product->name.($product->quantity > 1 ? " ×{$product->quantity}" : ''),
                        'start' => $product->expires_on->toDateString(),
                        'end' => $product->expires_on->toDateString(),
                        'calendarId' => $product->expiryStatus(),
                    ];
                }

                foreach ($scheduler->rulesFor($product) as $rule) {
                    $at = $scheduler->fireAt($product, $rule, $scheduler->deviceTimezone());

                    if ($at && $at->copy()->setTimezone($tz)->between($start, $end)) {
                        $day = $at->copy()->setTimezone($tz)->toDateString();
                        $events[] = [
                            'id' => "reminder-{$product->id}-{$rule->id}",
                            'title' => '🔔 '.$product->name.' ('.$at->copy()->setTimezone($tz)->format('H:i').')',
                            'start' => $day,
                            'end' => $day,
                            'calendarId' => 'reminder',
                        ];
                    }
                }
            });

        return $events;
    }

    /** Opens the details sheet; ids look like `product-5` or `reminder-5-2`. */
    public function showEvent(string $id): void
    {
        $parts = explode('-', $id);

        if (Product::find((int) ($parts[1] ?? 0))) {
            $this->selectedProductId = (int) $parts[1];
            $this->showSheet = true;
        }
    }

    public function render()
    {
        return view('livewire.pages.calendar.index', [
            'selected' => $this->selectedProductId ? Product::with(['category', 'location'])->find($this->selectedProductId) : null,
        ])->layout('layouts::app');
    }
}
