<?php

namespace App\Services\Calendar;

use App\Data\CalendarEventData;

/**
 * Events in the primary Google calendar of the user (Calendar API v3).
 */
class GoogleCalendarClient extends OAuthCalendarClient
{
    protected function eventsUrl(): string
    {
        return config()->string('calendar.google.events_url');
    }

    /**
     * An all-day event has "date" instead of "dateTime"; the end is exclusive.
     *
     * @return array<string, mixed>
     */
    protected function toPayload(CalendarEventData $event): array
    {
        return [
            'summary' => $event->title,
            'description' => $event->description,
            'start' => ['date' => $event->day->toDateString()],
            'end' => ['date' => $event->dayAfter()->toDateString()],
            // A task is something to do on that day; it does not make the day busy.
            'transparency' => 'transparent',
        ];
    }
}
