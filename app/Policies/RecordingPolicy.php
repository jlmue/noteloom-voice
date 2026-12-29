<?php

namespace App\Policies;

use App\Models\Recording;
use App\Models\User;

class RecordingPolicy
{
    public function view(User $user, Recording $recording): bool
    {
        return $recording->user_id === $user->id;
    }
}
