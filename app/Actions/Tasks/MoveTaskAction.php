<?php

namespace App\Actions\Tasks;

use App\Enums\TaskStageEnum;
use App\Models\Task;

final readonly class MoveTaskAction
{
    /**
     * Move a task to a column of the board. A column is not stored itself:
     * it follows from when the task was started and completed.
     */
    public function moveTask(Task $task, TaskStageEnum $stage): Task
    {
        $task->update(match ($stage) {
            TaskStageEnum::ToDo => ['started_at' => null, 'completed_at' => null],
            TaskStageEnum::InProgress => ['started_at' => $task->started_at ?? now(), 'completed_at' => null],
            TaskStageEnum::Done => ['completed_at' => $task->completed_at ?? now()],
        });

        return $task;
    }
}
