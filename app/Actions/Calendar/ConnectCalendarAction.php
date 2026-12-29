<?php

namespace App\Actions\Calendar;

use App\Models\CalendarConnection;

final readonly class ConnectCalendarAction
{
    public function __construct(private QueueCalendarSyncAction $queueCalendarSync) {}

    /**
     * Marks the calendar as connected and sends the tasks that already have a
     * due date on their way into it.
     *
     * @param  string|null  $refreshToken  null for Synology, which has none
     */
    public function connectCalendar(CalendarConnection $connection, ?string $refreshToken = null): CalendarConnection
    {
        $connection->update([
            'refresh_token' => $refreshToken,
            'connected_at' => now(),
            'last_error' => null,
        ]);

        $this->queueCalendarSync->queueFirstSync($connection);

        return $connection;
    }
}
