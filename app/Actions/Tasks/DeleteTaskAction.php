<?php

namespace App\Actions\Tasks;

use App\Models\Task;

final readonly class DeleteTaskAction
{
    /**
     * TaskObserver takes the task's events out of the connected calendars.
     */
    public function deleteTask(Task $task): void
    {
        // A soft delete: the task leaves every list and waits in the archive.
        $task->delete();
        // Its calendar events are gone from the calendars, so their rows go too.
        $task->calendarEvents()->delete();
    }
}
