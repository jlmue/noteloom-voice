<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\MoveTaskAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tasks\MoveTaskRequest;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;

/**
 * Moves a task between the columns of the board.
 */
class TaskStageController extends Controller
{
    public function update(MoveTaskRequest $request, Task $task, MoveTaskAction $moveTask): RedirectResponse
    {
        $moveTask->moveTask($task, $request->stage());

        return back();
    }
}
