<?php

namespace App\Observers;

use App\Models\Note;
use App\Models\Solution;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class UserObserver
{
    /**
     * The database deletes a user's notes and tasks with the user, but not
     * their solutions: those point at a note or a task without a foreign key.
     */
    public function deleting(User $user): void
    {
        Solution::query()
            ->whereHasMorph('solvable', [Note::class, Task::class], function (Builder $query) use ($user): void {
                // Archived notes and tasks included: their solutions go with the user as well.
                $query->where('user_id', $user->id)->withoutGlobalScopes();
            })
            ->delete();
    }
}
