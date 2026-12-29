<?php

namespace App\Actions\Calendar;

use App\Contracts\CalendarClientFactoryInterface;
use App\Contracts\CalendarClientInterface;
use App\Data\CalendarEventData;
use App\Exceptions\CalendarEventMissingException;
use App\Exceptions\CalendarException;
use App\Models\CalendarConnection;
use App\Models\CalendarEvent;
use App\Models\Task;

/**
 * Brings one calendar in step with one task. The sync goes one way: from this
 * application into the calendar.
 */
final readonly class SyncTaskToCalendarAction
{
    public function __construct(private CalendarClientFactoryInterface $clients) {}

    /**
     * A task with a due date has exactly one event in the calendar; anything
     * else has none.
     *
     * @throws CalendarException
     */
    public function syncTask(Task $task, CalendarConnection $connection): void
    {
        if (! $connection->isConnected() || $task->user_id !== $connection->user_id) {
            return;
        }

        $client = $this->clients->makeClientFor($connection->provider);
        $event = $connection->events()->where('task_id', $task->id)->first();

        if (! $task->isScheduled()) {
            $this->removeEvent($client, $connection, $event);
        } else {
            $this->writeEvent($client, $connection, $event, $task);
        }

        $this->clearEarlierError($connection);
    }

    private function removeEvent(CalendarClientInterface $client, CalendarConnection $connection, ?CalendarEvent $event): void
    {
        if ($event === null) {
            return;
        }

        $client->deleteEvent($connection, $event->external_id);
        $event->delete();
    }

    /**
     * An event the user deleted in the calendar is created again: the task
     * still has its due date here.
     */
    private function writeEvent(CalendarClientInterface $client, CalendarConnection $connection, ?CalendarEvent $event, Task $task): void
    {
        $data = CalendarEventData::fromTask($task);

        if ($event !== null) {
            try {
                $client->updateEvent($connection, $event->external_id, $data);

                return;
            } catch (CalendarEventMissingException) {
                // Falls through to create the event anew.
            }
        }

        $connection->events()->updateOrCreate(
            ['task_id' => $task->id],
            ['external_id' => $client->createEvent($connection, $data)],
        );
    }

    private function clearEarlierError(CalendarConnection $connection): void
    {
        if ($connection->last_error !== null) {
            $connection->update(['last_error' => null]);
        }
    }
}
