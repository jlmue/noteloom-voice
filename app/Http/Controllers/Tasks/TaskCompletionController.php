<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\CompleteTaskAction;
use App\Actions\Tasks\ReopenTaskAction;
use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TaskCompletionController extends Controller
{
    public function store(Task $task, CompleteTaskAction $completeTask): RedirectResponse
    {
        Gate::authorize('complete', $task);

        $completeTask->completeTask($task);

        return back();
    }

    public function destroy(Task $task, ReopenTaskAction $reopenTask): RedirectResponse
    {
        Gate::authorize('complete', $task);

        $reopenTask->reopenTask($task);

        return back();
    }
}
