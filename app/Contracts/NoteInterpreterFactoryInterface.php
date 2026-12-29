<?php

namespace App\Contracts;

use App\Models\User;

interface NoteInterpreterFactoryInterface
{
    /**
     * The interpreter that writes this user's notes: Claude with the API key
     * from their profile, or the plain transcript without one.
     */
    public function makeInterpreterFor(User $user): NoteInterpreterInterface;
}
