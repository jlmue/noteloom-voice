<?php

namespace App\Actions\Tasks;

use App\Models\Task;

final readonly class CompleteTaskAction
{
    public function completeTask(Task $task): Task
    {
        $task->update(['completed_at' => now()]);

        return $task;
    }
}
