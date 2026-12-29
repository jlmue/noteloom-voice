<?php

namespace App\Actions\Calendar;

use App\Jobs\RemoveCalendarEventJob;
use App\Jobs\SyncTaskToCalendarJob;
use App\Models\CalendarConnection;
use App\Models\CalendarEvent;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

/**
 * Decides which calendar jobs a change needs. Requests to the calendars are
 * slow and may fail, so they never run inside the request that saved the task.
 */
final readonly class QueueCalendarSyncAction
{
    /**
     * A task with a due date goes to every connected calendar of its owner.
     * Anything else only concerns the calendars that still show it.
     */
    public function queueTaskSync(Task $task): void
    {
        $connections = $task->isScheduled()
            ? CalendarConnection::query()->where('user_id', $task->user_id)->connected()->get()
            : $this->listCalendarsShowing($task);

        foreach ($connections as $connection) {
            SyncTaskToCalendarJob::dispatch($task, $connection)->afterCommit();
        }
    }

    /**
     * Called while the task still exists: its event records are deleted along
     * with it, and without their IDs nothing could be removed from a calendar.
     */
    public function queueEventRemovals(Task $task): void
    {
        $events = $task->calendarEvents()->with('connection')->get();

        foreach ($events as $event) {
            if ($event->connection->isConnected()) {
                RemoveCalendarEventJob::dispatch($event->connection, $event->external_id)->afterCommit();
            }
        }
    }

    /**
     * After connecting: every task that already has a due date.
     */
    public function queueFirstSync(CalendarConnection $connection): void
    {
        $connection->user->tasks()->scheduled()->chunkById(200, function (Collection $tasks) use ($connection): void {
            foreach ($tasks as $task) {
                SyncTaskToCalendarJob::dispatch($task, $connection)->afterCommit();
            }
        });
    }

    /**
     * @return Collection<int, CalendarConnection>
     */
    private function listCalendarsShowing(Task $task): Collection
    {
        return CalendarConnection::query()
            ->connected()
            ->whereIn('id', CalendarEvent::query()->where('task_id', $task->id)->select('calendar_connection_id'))
            ->get();
    }
}
