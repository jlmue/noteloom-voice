<?php

namespace App\Policies;

use App\Models\CalendarConnection;
use App\Models\User;

class CalendarConnectionPolicy
{
    /**
     * Connecting, testing and disconnecting all change the connection.
     */
    public function update(User $user, CalendarConnection $connection): bool
    {
        return $this->ownsConnection($user, $connection);
    }

    public function delete(User $user, CalendarConnection $connection): bool
    {
        return $this->ownsConnection($user, $connection);
    }

    private function ownsConnection(User $user, CalendarConnection $connection): bool
    {
        return $connection->user_id === $user->id;
    }
}
