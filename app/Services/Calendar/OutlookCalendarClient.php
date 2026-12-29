<?php

namespace App\Services\Calendar;

use App\Data\CalendarEventData;

/**
 * Events in the default calendar of a Microsoft 365 or Outlook.com account
 * (Microsoft Graph v1.0).
 */
class OutlookCalendarClient extends OAuthCalendarClient
{
    private const string MIDNIGHT = 'Y-m-d\T00:00:00';

    protected function eventsUrl(): string
    {
        return config()->string('calendar.outlook.events_url');
    }

    /**
     * Graph changes an event's ID when it moves to another calendar unless
     * asked for immutable IDs. The stored ID must stay valid.
     *
     * @return array<string, string>
     */
    protected function headers(): array
    {
        return ['Prefer' => 'IdType="ImmutableId"'];
    }

    /**
     * Graph wants an all-day event from midnight to midnight in one time zone.
     *
     * @return array<string, mixed>
     */
    protected function toPayload(CalendarEventData $event): array
    {
        return [
            'subject' => $event->title,
            'body' => ['contentType' => 'text', 'content' => $event->description],
            'isAllDay' => true,
            'start' => ['dateTime' => $event->day->format(self::MIDNIGHT), 'timeZone' => 'UTC'],
            'end' => ['dateTime' => $event->dayAfter()->format(self::MIDNIGHT), 'timeZone' => 'UTC'],
            'importance' => $event->isImportant ? 'high' : 'normal',
            // A task is something to do on that day; it does not make the day busy.
            'showAs' => 'free',
        ];
    }
}
