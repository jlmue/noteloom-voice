<?php

namespace App\Actions\Calendar;

use App\Enums\CalendarErrorEnum;
use App\Models\CalendarConnection;
use App\Services\Calendar\CalendarOAuthService;

final readonly class FlagCalendarConnectionAction
{
    public function __construct(private CalendarOAuthService $oauth) {}

    /**
     * Notes the error for the profile page. When the calendar no longer lets
     * the application in, the tokens go too: the page then offers "Reconnect"
     * and no job tries again in vain.
     */
    public function flagConnection(CalendarConnection $connection, CalendarErrorEnum $error): CalendarConnection
    {
        if (! $error->endsConnection()) {
            $connection->update(['last_error' => $error]);

            return $connection;
        }

        $connection->update(['last_error' => $error, 'refresh_token' => null, 'connected_at' => null]);
        $this->oauth->forgetAccessToken($connection);

        return $connection;
    }
}
