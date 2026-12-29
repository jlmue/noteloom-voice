<?php

namespace App\Actions\Calendar;

use App\Data\CalendarCredentials;
use App\Enums\CalendarProviderEnum;
use App\Models\CalendarConnection;
use App\Models\User;
use App\Services\Calendar\CalendarOAuthService;

final readonly class SaveCalendarConnectionAction
{
    public function __construct(private CalendarOAuthService $oauth) {}

    /**
     * New credentials end the old connection: its tokens belong to the
     * credentials they replace. The model encrypts the secrets.
     */
    public function saveConnection(User $user, CalendarProviderEnum $provider, CalendarCredentials $credentials): CalendarConnection
    {
        $connection = $user->calendarConnections()->updateOrCreate(['provider' => $provider], [
            ...$credentials->toAttributes(),
            'refresh_token' => null,
            'connected_at' => null,
            'last_error' => null,
        ]);

        $this->oauth->forgetAccessToken($connection);

        return $connection;
    }
}
