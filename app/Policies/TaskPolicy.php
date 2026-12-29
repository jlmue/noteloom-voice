<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * Also covers what belongs to the task: its solutions, and making it a note.
     */
    public function update(User $user, Task $task): bool
    {
        return $this->ownsTask($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->ownsTask($user, $task);
    }

    /**
     * Completing, reopening and moving on the board.
     */
    public function complete(User $user, Task $task): bool
    {
        return $this->ownsTask($user, $task);
    }

    /**
     * Only what is in the archive can come back from it.
     */
    public function restore(User $user, Task $task): bool
    {
        return $this->ownsTask($user, $task) && $task->trashed();
    }

    private function ownsTask(User $user, Task $task): bool
    {
        return $task->user_id === $user->id;
    }
}
