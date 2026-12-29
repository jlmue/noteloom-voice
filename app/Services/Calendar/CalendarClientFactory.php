<?php

namespace App\Services\Calendar;

use App\Contracts\CalendarClientFactoryInterface;
use App\Contracts\CalendarClientInterface;
use App\Enums\CalendarProviderEnum;

final readonly class CalendarClientFactory implements CalendarClientFactoryInterface
{
    public function __construct(
        private GoogleCalendarClient $google,
        private OutlookCalendarClient $outlook,
        private SynologyCalendarClient $synology,
    ) {}

    public function makeClientFor(CalendarProviderEnum $provider): CalendarClientInterface
    {
        return match ($provider) {
            CalendarProviderEnum::Google => $this->google,
            CalendarProviderEnum::Outlook => $this->outlook,
            CalendarProviderEnum::Synology => $this->synology,
        };
    }
}
