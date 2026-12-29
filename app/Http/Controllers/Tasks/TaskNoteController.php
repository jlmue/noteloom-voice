<?php

namespace App\Http\Controllers\Tasks;

use App\Actions\Tasks\ConvertTaskToNoteAction;
use App\Enums\EntryKindEnum;
use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Makes a task a note: the note of a task is created once, and the task is gone.
 */
class TaskNoteController extends Controller
{
    public function store(Task $task, ConvertTaskToNoteAction $convertTaskToNote): RedirectResponse
    {
        Gate::authorize('update', $task);

        $note = $convertTaskToNote->convertTaskToNote($task);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task turned into a note.')]);

        // The entry now lives in the other list: go there and let its card pulse once.
        Inertia::flash('createdEntry', ['kind' => EntryKindEnum::Note->value, 'id' => $note->id]);

        return to_route('notes.index');
    }
}
