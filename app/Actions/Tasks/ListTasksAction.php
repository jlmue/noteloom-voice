<?php

namespace App\Actions\Tasks;

use App\Data\EntryFilters;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;

final readonly class ListTasksAction
{
    private const int TASKS_PER_PAGE = 20;

    /**
     * One page of the user's tasks that pass the filters: open ones by priority, then the completed ones.
     *
     * @return Paginator<int, Task>
     */
    public function listTasks(User $user, EntryFilters $filters): Paginator
    {
        return $user->tasks()
            ->filteredBy($filters)
            ->inListOrder()
            ->simplePaginate(self::TASKS_PER_PAGE);
    }

    public function countOpenTasks(User $user): int
    {
        return $user->tasks()->open()->count();
    }
}
