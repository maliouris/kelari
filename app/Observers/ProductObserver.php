<?php

namespace App\Observers;

use App\Models\Product;
use App\Services\ExpiryScheduler;

class ProductObserver
{
    public function __construct(private ExpiryScheduler $scheduler) {}

    public function created(Product $product): void
    {
        $this->scheduler->scheduleFor($product);
    }

    public function updated(Product $product): void
    {
        if ($product->wasChanged(['name', 'expires_on', 'location_id', 'reminder_mode', 'consumed_at'])) {
            $this->scheduler->rescheduleFor($product);
        }
    }

    public function deleted(Product $product): void
    {
        $this->scheduler->cancelFor($product);
    }
}
