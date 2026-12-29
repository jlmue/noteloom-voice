<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\ListTimelineAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\IndexTimelineRequest;
use App\Http\Resources\TimelineUserResource;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The due dates of every user's tasks, week by week, for managers.
 */
class TimelineController extends Controller
{
    public function index(IndexTimelineRequest $request, ListTimelineAction $listTimeline): Response
    {
        $firstDay = $request->firstDay();
        $filters = $request->toFilters();

        return Inertia::render('timeline/Index', [
            'from' => $firstDay->toDateString(),
            'weeks' => ListTimelineAction::WEEKS,
            'filters' => $filters->toArray(),
            'people' => TimelineUserResource::collection($listTimeline->listPeople())->resolve(),
            'users' => TimelineUserResource::collection($listTimeline->listUsersWithDueTasks($firstDay, $filters))->resolve(),
        ]);
    }
}
