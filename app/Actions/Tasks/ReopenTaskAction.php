<?php

namespace App\Actions\Tasks;

use App\Models\Task;

final readonly class ReopenTaskAction
{
    public function reopenTask(Task $task): Task
    {
        $task->update(['completed_at' => null]);

        return $task;
    }
}
