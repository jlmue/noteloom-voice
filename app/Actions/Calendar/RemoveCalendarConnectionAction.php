<?php

namespace App\Actions\Calendar;

use App\Models\CalendarConnection;
use App\Services\Calendar\CalendarOAuthService;

final readonly class RemoveCalendarConnectionAction
{
    public function __construct(private CalendarOAuthService $oauth) {}

    /**
     * Removes the credentials, the tokens and the record of the synced events.
     * The events themselves stay in the calendar.
     */
    public function removeConnection(CalendarConnection $connection): void
    {
        $this->oauth->forgetAccessToken($connection);
        $connection->delete();
    }
}
