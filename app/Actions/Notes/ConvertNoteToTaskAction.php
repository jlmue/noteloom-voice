<?php

namespace App\Actions\Notes;

use App\Actions\Solutions\MoveSolutionsAction;
use App\Models\Note;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final readonly class ConvertNoteToTaskAction
{
    public function __construct(private MoveSolutionsAction $moveSolutions) {}

    /**
     * A note and a task are rows of two tables, so the note is written anew as
     * a task and then deleted. The task keeps the day the note was written, its
     * title and text in every language and the solutions Claude found for it.
     */
    public function convertNoteToTask(Note $note, ?CarbonImmutable $dueDate): Task
    {
        return DB::transaction(function () use ($note, $dueDate): Task {
            $task = $note->user->tasks()->make([...$note->getTranslationsArray(), 'is_important' => $note->is_important, 'due_date' => $dueDate]);
            $task->created_at = $note->created_at;
            $task->save();

            // Before the note goes: deleting it deletes the solutions it still has.
            $this->moveSolutions->moveSolutions($note, $task);
            $note->forceDelete();

            return $task;
        });
    }
}
