<?php

namespace App\Actions\Calendar;

use App\Exceptions\CalendarException;
use App\Models\CalendarConnection;
use App\Services\Calendar\CalendarOAuthService;

final readonly class CompleteCalendarAuthorizationAction
{
    public function __construct(
        private CalendarOAuthService $oauth,
        private ConnectCalendarAction $connectCalendar,
    ) {}

    /**
     * The last step of the consent: the code becomes the refresh token.
     *
     * @throws CalendarException
     */
    public function completeAuthorization(CalendarConnection $connection, string $code): CalendarConnection
    {
        $refreshToken = $this->oauth->exchangeCode($connection, $code);

        return $this->connectCalendar->connectCalendar($connection, $refreshToken);
    }
}
