<?php

namespace App\Actions\Calendar;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListTasksWithDueDateAction
{
    /** Far more than one person plans; it keeps the export file and the query bounded. */
    private const int TASK_LIMIT = 5000;

    /**
     * Every task of the user a calendar can show, open and done, latest first.
     *
     * @return Collection<int, Task>
     */
    public function listTasksWithDueDate(User $user): Collection
    {
        return $user->tasks()
            ->scheduled()
            ->orderByDesc('due_date')
            ->orderByDesc('id')
            ->limit(self::TASK_LIMIT)
            ->get();
    }
}
