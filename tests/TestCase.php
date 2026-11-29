<?php

namespace Tests;

use App\Services\ExpiryScheduler;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\FakeExpiryScheduler;

abstract class TestCase extends BaseTestCase
{
    protected FakeExpiryScheduler $scheduler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->scheduler = new FakeExpiryScheduler;
        $this->app->instance(ExpiryScheduler::class, $this->scheduler);
    }
}
