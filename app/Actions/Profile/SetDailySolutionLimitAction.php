<?php

namespace App\Actions\Profile;

use App\Models\User;

final readonly class SetDailySolutionLimitAction
{
    /**
     * How many web searches the daily run may start for the user. Zero turns it off.
     */
    public function setDailySolutionLimit(User $user, int $limit): User
    {
        $user->update(['daily_solution_limit' => $limit]);

        return $user;
    }
}
