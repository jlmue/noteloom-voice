<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;

final readonly class ListArchivedTasksAction
{
    private const int TASKS_PER_PAGE = 30;

    /**
     * One page of the user's archived tasks, the one archived last first.
     *
     * @return Paginator<int, Task>
     */
    public function listArchivedTasks(User $user): Paginator
    {
        return $user->tasks()
            ->onlyTrashed()
            ->latest('deleted_at')
            ->latest('id')
            ->simplePaginate(self::TASKS_PER_PAGE);
    }

    public function countArchivedTasks(User $user): int
    {
        return $user->tasks()->onlyTrashed()->count();
    }
}
