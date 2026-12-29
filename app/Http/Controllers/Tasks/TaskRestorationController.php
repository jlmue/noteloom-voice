<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\RestoreTaskAction;
use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Brings an archived task back from the archive page.
 */
class TaskRestorationController extends Controller
{
    public function store(Task $task, RestoreTaskAction $restoreTask): RedirectResponse
    {
        Gate::authorize('restore', $task);

        $restoreTask->restoreTask($task);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The task is back in your tasks.')]);

        return back();
    }
}
