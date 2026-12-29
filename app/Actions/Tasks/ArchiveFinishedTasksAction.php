<?php

namespace App\Actions\Tasks;

use App\Models\Task;

final readonly class ArchiveFinishedTasksAction
{
    /** How long a finished task stays on the board and in the calendar. */
    public const int DAYS_UNTIL_ARCHIVED = 7;

    /**
     * Soft deletes the tasks completed a week ago or earlier and returns how many.
     */
    public function archiveFinishedTasks(): int
    {
        return Task::query()
            ->where('completed_at', '<=', now()->subDays(self::DAYS_UNTIL_ARCHIVED))
            ->delete();
    }
}
