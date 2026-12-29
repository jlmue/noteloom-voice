<?php

namespace App\Actions\Tasks;

use App\Data\TimelineFilters;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

final readonly class ListTimelineAction
{
    /** How many weeks the timeline shows at once. */
    public const int WEEKS = 4;

    /**
     * Every user with a task due in the weeks from this Monday on that passes the filters, each with those tasks by due date.
     *
     * @return Collection<int, User>
     */
    public function listUsersWithDueTasks(CarbonImmutable $firstDay, TimelineFilters $filters): Collection
    {
        $lastDay = $firstDay->addWeeks(self::WEEKS)->subDay();
        $dueInWeeks = fn (Builder|HasMany $query) => $query
            ->whereDate('due_date', '>=', $firstDay)
            ->whereDate('due_date', '<=', $lastDay)
            ->when($filters->importantOnly, fn (Builder|HasMany $query) => $query->where('is_important', true))
            ->when($filters->openOnly, fn (Builder|HasMany $query) => $query->whereNull('completed_at'));

        return User::query()
            ->when($filters->userIds !== [], fn (Builder $query) => $query->whereKey($filters->userIds))
            ->whereHas('tasks', $dueInWeeks)
            ->with(['tasks' => fn (HasMany $query) => $dueInWeeks($query)->orderBy('due_date')->orderByDesc('is_important')->orderBy('id')])
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Everyone the timeline can be narrowed to, by name.
     *
     * @return Collection<int, User>
     */
    public function listPeople(): Collection
    {
        return User::query()->orderBy('name')->orderBy('id')->get();
    }
}
