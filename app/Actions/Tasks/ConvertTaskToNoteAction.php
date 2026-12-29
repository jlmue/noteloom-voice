<?php

namespace App\Actions\Tasks;

use App\Actions\Solutions\MoveSolutionsAction;
use App\Models\Note;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

final readonly class ConvertTaskToNoteAction
{
    public function __construct(private MoveSolutionsAction $moveSolutions) {}

    /**
     * Writes the task anew as a note with its solutions, then deletes it; the due date and the place on the board are dropped.
     */
    public function convertTaskToNote(Task $task): Note
    {
        return DB::transaction(function () use ($task): Note {
            $note = $task->user->notes()->make([...$task->getTranslationsArray(), 'is_important' => $task->is_important]);
            $note->created_at = $task->created_at;
            $note->save();

            // Before the task goes: deleting it deletes the solutions it still has.
            $this->moveSolutions->moveSolutions($task, $note);
            $task->forceDelete();

            return $note;
        });
    }
}
