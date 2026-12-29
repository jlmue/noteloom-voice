<?php

namespace App\Observers;

use App\Actions\Calendar\QueueCalendarSyncAction;
use App\Models\Task;

/**
 * The one place that keeps connected calendars in step with the tasks:
 * whatever creates, changes, completes, reopens or deletes a task passes here.
 */
class TaskObserver
{
    public function __construct(private readonly QueueCalendarSyncAction $queueCalendarSync) {}

    /**
     * "saved", not "created" or "updated": only then are the title and text in
     * the translations table. A save that changed nothing queues nothing.
     */
    public function saved(Task $task): void
    {
        if ($task->isSavingChanges()) {
            $this->queueCalendarSync->queueTaskSync($task);
        }
    }

    /**
     * "deleting", not "deleted": the IDs of the task's calendar events are
     * read before the database deletes them together with the task.
     */
    public function deleting(Task $task): void
    {
        $this->queueCalendarSync->queueEventRemovals($task);
    }
}
