<?php

namespace App\Actions\Notes;

use App\Models\Note;

final readonly class RestoreNoteAction
{
    /**
     * Takes the note out of the archive and back into the list. Its solutions
     * stayed with it, so they come back too.
     */
    public function restoreNote(Note $note): Note
    {
        $note->restore();

        return $note;
    }
}
