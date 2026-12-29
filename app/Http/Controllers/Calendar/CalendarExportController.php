<?php

namespace App\Http\Controllers\Calendar;

use App\Actions\Calendar\ListTasksWithDueDateAction;
use App\Data\CalendarEventData;
use App\Http\Controllers\Controller;
use App\Services\Calendar\IcsCalendarWriter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CalendarExportController extends Controller
{
    private const string FILE_NAME = 'noteloom-tasks.ics';

    /**
     * Download every task with a due date as an iCalendar file.
     */
    public function show(Request $request, ListTasksWithDueDateAction $listTasks, IcsCalendarWriter $writer): Response
    {
        $events = $listTasks->listTasksWithDueDate($request->user())->map(CalendarEventData::fromTask(...));

        return response($writer->writeCalendar($events, __(':app tasks', ['app' => config()->string('app.name')])), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.self::FILE_NAME.'"',
        ]);
    }
}
