<?php

namespace App\Actions\Tasks;

use App\Models\Task;

final readonly class RestoreTaskAction
{
    /**
     * Takes the task out of the archive reopened, or the nightly clean-up would archive it again at once.
     */
    public function restoreTask(Task $task): Task
    {
        $task->completed_at = null;
        $task->restore();

        return $task;
    }
}
