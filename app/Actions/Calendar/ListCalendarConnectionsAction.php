<?php

namespace App\Actions\Calendar;

use App\Enums\CalendarProviderEnum;
use App\Models\CalendarConnection;
use App\Models\User;
use Illuminate\Support\Collection;

final readonly class ListCalendarConnectionsAction
{
    /**
     * One entry per calendar service, in a fixed order. A service the user has
     * not set up comes as an unsaved connection, so the profile shows its form.
     *
     * @return Collection<int, CalendarConnection>
     */
    public function listConnections(User $user): Collection
    {
        $saved = $user->calendarConnections()->get()->keyBy(fn (CalendarConnection $connection): string => $connection->provider->value);

        return collect(CalendarProviderEnum::cases())->map(
            fn (CalendarProviderEnum $provider): CalendarConnection => $saved->get($provider->value)
                ?? new CalendarConnection(['provider' => $provider]),
        );
    }
}
