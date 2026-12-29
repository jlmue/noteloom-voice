<?php

namespace App\Providers;

use App\Contracts\CalendarClientFactoryInterface;
use App\Services\Calendar\CalendarClientFactory;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the calendar sync. The calendar services stay behind
 * CalendarClientInterface; tests swap the factory for a fake.
 */
class CalendarServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CalendarClientFactoryInterface::class, CalendarClientFactory::class);
    }
}
