<?php

namespace App\Jobs;

use App\Actions\Calendar\FlagCalendarConnectionAction;
use App\Contracts\CalendarClientFactoryInterface;
use App\Models\CalendarConnection;

/**
 * Removes the event of a deleted task from one connected calendar. The task is
 * gone by the time this runs, so the job carries the event's ID itself.
 */
class RemoveCalendarEventJob extends CalendarJob
{
    public function __construct(CalendarConnection $calendar, public string $externalId)
    {
        parent::__construct($calendar);
    }

    public function handle(CalendarClientFactoryInterface $clients, FlagCalendarConnectionAction $flagConnection): void
    {
        if (! $this->calendar->isConnected()) {
            return;
        }

        $client = $clients->makeClientFor($this->calendar->provider);

        $this->attempt(fn () => $client->deleteEvent($this->calendar, $this->externalId), $flagConnection);
    }
}
