<?php

namespace App\Jobs;

use App\Actions\Calendar\FlagCalendarConnectionAction;
use App\Enums\CalendarErrorEnum;
use App\Exceptions\CalendarAccessLostException;
use App\Exceptions\CalendarSyncFailedException;
use App\Models\CalendarConnection;
use Closure;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * What every job that talks to a calendar shares: patience with a busy
 * server, and none with a calendar that has locked the application out.
 */
abstract class CalendarJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 60;

    /**
     * A task or connection deleted before the job ran leaves nothing to sync.
     */
    public bool $deleteWhenMissingModels = true;

    /**
     * Named "calendar" because a job's own $connection is its queue connection.
     */
    public function __construct(public CalendarConnection $calendar) {}

    /**
     * Seconds to wait before each further attempt: rate limits (429) and
     * server errors (5xx) usually pass within minutes.
     *
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 600, 1800];
    }

    /**
     * Runs the calendar work. Lost access is noted on the connection, which
     * also ends the retries; a failure that cannot heal fails the job at once.
     *
     * @param  Closure(): void  $work
     */
    protected function attempt(Closure $work, FlagCalendarConnectionAction $flagConnection): void
    {
        try {
            $work();
        } catch (CalendarAccessLostException $exception) {
            $flagConnection->flagConnection($this->calendar, $exception->reason);
        } catch (CalendarSyncFailedException $exception) {
            if ($exception->isRetryable) {
                throw $exception;
            }

            $this->fail($exception);
        }
    }

    /**
     * Laravel has logged the reason; the profile page shows that the sync failed.
     */
    public function failed(?Throwable $exception): void
    {
        app(FlagCalendarConnectionAction::class)->flagConnection($this->calendar, CalendarErrorEnum::SyncFailed);
    }
}
