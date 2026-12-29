<?php

namespace App\Http\Controllers\Notes;

use App\Actions\Notes\ConvertNoteToTaskAction;
use App\Enums\EntryKindEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Notes\ConvertNoteToTaskRequest;
use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Makes a note a task: the task of a note is created once, and the note is gone.
 */
class NoteTaskController extends Controller
{
    public function store(ConvertNoteToTaskRequest $request, Note $note, ConvertNoteToTaskAction $convertNoteToTask): RedirectResponse
    {
        $task = $convertNoteToTask->convertNoteToTask($note, $request->dueDate());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note turned into a task.')]);

        // The entry now lives in the other list: go there and let its card pulse once.
        Inertia::flash('createdEntry', ['kind' => EntryKindEnum::Task->value, 'id' => $task->id]);

        return to_route('tasks.index');
    }
}
