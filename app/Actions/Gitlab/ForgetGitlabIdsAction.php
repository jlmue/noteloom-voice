<?php

namespace App\Actions\Gitlab;

use App\Enums\EntryKindEnum;
use App\Models\Solution;
use App\Models\SolutionMessage;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Forgets which GitLab issue and comments stand for tasks, solutions and
 * chat messages. Nothing changes in GitLab; the next sync finds what is
 * there by its markers or creates it anew.
 */
final readonly class ForgetGitlabIdsAction
{
    /**
     * For every task of the user, archived ones included: the stored IDs
     * belong to one project and mean nothing in another.
     */
    public function forgetIdsOfUser(User $user): void
    {
        $this->forgetIdsOf(Task::withTrashed()->where('user_id', $user->id));
    }

    /**
     * For one task whose issue is gone from GitLab.
     */
    public function forgetIdsOfTask(Task $task): void
    {
        $this->forgetIdsOf(Task::withTrashed()->whereKey($task->id));
    }

    /**
     * Plain updates in one transaction: no model events, so no calendar sync
     * is queued, and the tasks keep their "updated at".
     *
     * @param  Builder<Task>  $tasks
     */
    private function forgetIdsOf(Builder $tasks): void
    {
        $solutions = Solution::query()
            ->where('solvable_type', EntryKindEnum::Task->value)
            ->whereIn('solvable_id', (clone $tasks)->select('id'));

        DB::transaction(function () use ($tasks, $solutions): void {
            SolutionMessage::query()->whereIn('solution_id', (clone $solutions)->select('id'))->toBase()->update(['gitlab_note_id' => null]);
            $solutions->toBase()->update(['gitlab_note_id' => null]);
            $tasks->toBase()->update(['gitlab_issue_iid' => null]);
        });
    }
}
