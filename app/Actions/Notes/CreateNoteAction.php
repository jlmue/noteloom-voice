<?php

namespace App\Actions\Notes;

use App\Actions\Translations\QueueEntryTranslationAction;
use App\Data\NoteData;
use App\Models\Note;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class CreateNoteAction
{
    public function __construct(private QueueEntryTranslationAction $queueTranslation) {}

    /**
     * A note written in one language gets the others from Claude on the queue.
     */
    public function createNote(User $user, NoteData $data): Note
    {
        // One transaction, so what the observers queue after the commit sees the title and text.
        $note = DB::transaction(fn (): Note => $user->notes()->create([...$data->textAttributes(), ...$data->toAttributes()]));

        $this->queueTranslation->queueTranslation($note);

        return $note;
    }
}
