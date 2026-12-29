<?php

namespace App\Actions\Notes;

use App\Actions\Entries\UpdateEntryAction;
use App\Data\NoteData;
use App\Models\Note;

final readonly class UpdateNoteAction
{
    public function __construct(private UpdateEntryAction $updateEntry) {}

    public function updateNote(Note $note, NoteData $data): Note
    {
        $this->updateEntry->updateEntry($note, $data->texts, $data->toAttributes());

        return $note;
    }
}
