<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\ListCalendarTasksAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\IndexCalendarRequest;
use App\Http\Resources\TaskResource;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(IndexCalendarRequest $request, ListCalendarTasksAction $listCalendarTasks): Response
    {
        $month = $request->month();

        return Inertia::render('calendar/Index', [
            'month' => $month->format('Y-m'),
            'tasks' => TaskResource::collection($listCalendarTasks->listTasksAround($request->user(), $month))->resolve(),
            'unscheduledCount' => $listCalendarTasks->countOpenTasksWithoutDueDate($request->user()),
        ]);
    }
}
