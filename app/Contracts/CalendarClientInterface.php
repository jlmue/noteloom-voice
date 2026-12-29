<?php

namespace App\Contracts;

use App\Data\CalendarEventData;
use App\Exceptions\CalendarAccessLostException;
use App\Exceptions\CalendarEventMissingException;
use App\Exceptions\CalendarSyncFailedException;
use App\Models\CalendarConnection;

/**
 * Writes all-day events into one kind of calendar (Google, Outlook, Synology).
 */
interface CalendarClientInterface
{
    /**
     * @return string the ID the calendar gave the event, needed to change it later
     *
     * @throws CalendarAccessLostException
     * @throws CalendarSyncFailedException
     */
    public function createEvent(CalendarConnection $connection, CalendarEventData $event): string;

    /**
     * @throws CalendarAccessLostException
     * @throws CalendarEventMissingException when the event was deleted in the calendar
     * @throws CalendarSyncFailedException
     */
    public function updateEvent(CalendarConnection $connection, string $externalId, CalendarEventData $event): void;

    /**
     * An event that is already gone counts as deleted.
     *
     * @throws CalendarAccessLostException
     * @throws CalendarSyncFailedException
     */
    public function deleteEvent(CalendarConnection $connection, string $externalId): void;
}
