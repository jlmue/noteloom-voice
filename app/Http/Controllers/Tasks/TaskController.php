<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\CreateTaskAction;
use App\Actions\Tasks\DeleteTaskAction;
use App\Actions\Tasks\ListTasksAction;
use App\Actions\Tasks\UpdateTaskAction;
use App\Enums\EntryKindEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entries\IndexEntriesRequest;
use App\Http\Requests\Tasks\StoreTaskRequest;
use App\Http\Requests\Tasks\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(IndexEntriesRequest $request, ListTasksAction $listTasks): Response
    {
        $filters = $request->toFilters();

        return Inertia::render('tasks/Index', [
            // Loaded page by page as the user scrolls, see <InfiniteScroll> in the page.
            'entries' => Inertia::scroll(fn () => TaskResource::collection($listTasks->listTasks($request->user(), $filters))),
            'openCount' => $listTasks->countOpenTasks($request->user()),
            'filters' => $filters->toArray(),
        ]);
    }

    public function store(StoreTaskRequest $request, CreateTaskAction $createTask): RedirectResponse
    {
        $task = $createTask->createTask($request->user(), $request->toTaskData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task added.')]);
        // The new card pulses once; a note and a task can share an ID, so the kind goes with it.
        Inertia::flash('createdEntry', ['kind' => EntryKindEnum::Task->value, 'id' => $task->id]);

        return back();
    }

    public function update(UpdateTaskRequest $request, Task $task, UpdateTaskAction $updateTask): RedirectResponse
    {
        $updateTask->updateTask($task, $request->toTaskData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Changes saved.')]);

        return back();
    }

    public function destroy(Task $task, DeleteTaskAction $deleteTask): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $deleteTask->deleteTask($task);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task moved to the archive.')]);

        return back();
    }
}
