<?php

namespace App\Jobs;

use App\Actions\Calendar\FlagCalendarConnectionAction;
use App\Actions\Calendar\SyncTaskToCalendarAction;
use App\Models\CalendarConnection;
use App\Models\Task;
use Illuminate\Queue\Middleware\WithoutOverlapping;

/**
 * Creates, updates or removes the event of one task in one connected calendar.
 */
class SyncTaskToCalendarJob extends CalendarJob
{
    public function __construct(public Task $task, CalendarConnection $calendar)
    {
        parent::__construct($calendar);
    }

    /**
     * Two quick edits of a task must not both create its event, so the jobs
     * of one task and calendar run one after the other.
     *
     * @return list<object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping("{$this->task->id}:{$this->calendar->id}"))->releaseAfter(10)->expireAfter(180),
        ];
    }

    public function handle(SyncTaskToCalendarAction $syncTask, FlagCalendarConnectionAction $flagConnection): void
    {
        $this->attempt(fn () => $syncTask->syncTask($this->task, $this->calendar), $flagConnection);
    }
}
