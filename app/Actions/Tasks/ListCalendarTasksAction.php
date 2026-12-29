<?php

namespace App\Actions\Tasks;

use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final readonly class ListCalendarTasksAction
{
    private const int TASK_LIMIT = 500;

    /**
     * The tasks of a month in whole weeks: each on its due date, a done task without one on the day it was completed.
     *
     * @return Collection<int, Task>
     */
    public function listTasksAround(User $user, CarbonImmutable $month): Collection
    {
        $from = $month->startOfMonth()->subDays(6)->startOfDay();
        $until = $month->endOfMonth()->addDays(6)->endOfDay();

        return $user->tasks()
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $query) => $query
                    ->whereDate('due_date', '>=', $from)
                    ->whereDate('due_date', '<=', $until))
                ->orWhere(fn (Builder $query) => $query
                    ->whereNull('due_date')
                    ->whereBetween('completed_at', [$from, $until])))
            ->inListOrder()
            ->limit(self::TASK_LIMIT)
            ->get();
    }

    /**
     * Tasks without a due date have no place in a calendar, so the page counts them.
     */
    public function countOpenTasksWithoutDueDate(User $user): int
    {
        return $user->tasks()->open()->whereNull('due_date')->count();
    }
}
