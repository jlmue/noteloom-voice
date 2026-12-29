<?php

namespace App\Actions\Calendar;

use App\Models\CalendarConnection;
use App\Services\Calendar\CalendarOAuthService;

final readonly class DisconnectCalendarAction
{
    public function __construct(private CalendarOAuthService $oauth) {}

    /**
     * Stops the sync. The tokens and the record of which event belongs to
     * which task go; the events themselves stay in the calendar, and so do
     * the saved credentials, ready to connect again.
     */
    public function disconnectCalendar(CalendarConnection $connection): CalendarConnection
    {
        $connection->events()->delete();
        $connection->update(['refresh_token' => null, 'connected_at' => null, 'last_error' => null]);
        $this->oauth->forgetAccessToken($connection);

        return $connection;
    }
}
