<?php

namespace App\Actions\Calendar;

use App\Enums\CalendarErrorEnum;
use App\Exceptions\CalendarAccessLostException;
use App\Exceptions\CalendarSyncFailedException;
use App\Models\CalendarConnection;
use App\Services\Calendar\SynologyCalendarClient;

final readonly class TestCalendarConnectionAction
{
    public function __construct(
        private SynologyCalendarClient $synology,
        private ConnectCalendarAction $connectCalendar,
        private FlagCalendarConnectionAction $flagConnection,
    ) {}

    /**
     * Synology has no consent page: the calendar counts as connected once the
     * server lets the saved account in.
     *
     * @return bool whether the calendar is connected now
     */
    public function testConnection(CalendarConnection $connection): bool
    {
        try {
            $this->synology->testConnection($connection);
        } catch (CalendarAccessLostException $exception) {
            $this->flagConnection->flagConnection($connection, $exception->reason);

            return false;
        } catch (CalendarSyncFailedException) {
            $this->flagConnection->flagConnection($connection, CalendarErrorEnum::Unreachable);

            return false;
        }

        $this->connectCalendar->connectCalendar($connection);

        return true;
    }
}
