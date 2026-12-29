<?php

namespace App\Contracts;

use App\Enums\CalendarProviderEnum;

interface CalendarClientFactoryInterface
{
    public function makeClientFor(CalendarProviderEnum $provider): CalendarClientInterface;
}
