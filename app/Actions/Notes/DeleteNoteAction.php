<?php

namespace App\Actions\Notes;

use App\Models\Note;

final readonly class DeleteNoteAction
{
    public function deleteNote(Note $note): void
    {
        // A soft delete: the note leaves the list and waits in the archive.
        $note->delete();
    }
}
