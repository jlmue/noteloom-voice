<?php

namespace App\Actions\Gitlab;

use App\Exceptions\GitlabRequestFailedException;
use App\Models\GitlabConnection;
use App\Models\Task;
use Illuminate\Support\Facades\Log;

/**
 * One run of the scheduled GitLab sync: for every user who switched it on,
 * one task that still needs it. The task with the lowest ID goes first, so
 * every task gets its turn. Archived tasks are left alone.
 */
final readonly class SyncNextTasksToGitlabAction
{
    public function __construct(private SyncTaskToGitlabAction $syncTask) {}

    /**
     * @return int how many tasks were synced
     */
    public function syncNextTasks(): int
    {
        $synced = 0;

        GitlabConnection::query()->enabled()->each(function (GitlabConnection $connection) use (&$synced): void {
            $synced += (int) $this->syncNextTaskOf($connection);
        });

        return $synced;
    }

    /**
     * A failure is noted for the profile page and ends the run for this user
     * only. The sync stays switched on: the next run tries again.
     */
    private function syncNextTaskOf(GitlabConnection $connection): bool
    {
        $task = Task::query()->where('user_id', $connection->user_id)->needingGitlabSync()->oldest('id')->first();

        if ($task === null) {
            return false;
        }

        try {
            $this->syncTask->syncTask($task, $connection);
        } catch (GitlabRequestFailedException $exception) {
            $connection->update(['last_error' => $exception->error]);
            Log::warning('GitLab sync failed.', ['gitlab_connection_id' => $connection->id, 'task_id' => $task->id, 'error' => $exception->error->value]);

            return false;
        }

        $connection->update(['last_synced_at' => now(), 'last_error' => null]);

        return true;
    }
}
