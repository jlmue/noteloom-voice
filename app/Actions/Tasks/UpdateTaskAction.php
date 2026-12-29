<?php

namespace App\Actions\Tasks;

use App\Actions\Entries\UpdateEntryAction;
use App\Data\TaskData;
use App\Models\Task;

final readonly class UpdateTaskAction
{
    public function __construct(private UpdateEntryAction $updateEntry) {}

    /**
     * An edit leaves the place on the board alone: started and completed stay as they are.
     */
    public function updateTask(Task $task, TaskData $data): Task
    {
        $this->updateEntry->updateEntry($task, $data->texts, $data->toAttributes());

        return $task;
    }
}
