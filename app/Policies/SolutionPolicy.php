<?php

namespace App\Policies;

use App\Models\Solution;
use App\Models\User;

class SolutionPolicy
{
    public function delete(User $user, Solution $solution): bool
    {
        return $solution->solvable->user_id === $user->id;
    }
}
