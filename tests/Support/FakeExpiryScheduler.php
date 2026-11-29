<?php

namespace Tests\Support;

use App\Services\ExpiryScheduler;

/** Records what would be sent to the native plugin instead of calling it. */
class FakeExpiryScheduler extends ExpiryScheduler
{
    /** @var array<int, array<string, mixed>> */
    public array $scheduled = [];

    /** @var array<int, string> */
    public array $cancelled = [];

    protected function dispatchSchedule(array $payload): void
    {
        $this->scheduled[] = $payload;
    }

    protected function dispatchCancel(string $key): void
    {
        $this->cancelled[] = $key;
    }

    public function reset(): void
    {
        $this->scheduled = [];
        $this->cancelled = [];
    }
}
