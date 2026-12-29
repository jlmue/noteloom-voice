<?php

namespace App\Actions\Notes;

use App\Models\Note;

final readonly class DeleteArchivedNotesAction
{
    /** How long a deleted note waits in the archive. */
    public const int MONTHS_IN_ARCHIVE = 1;

    /**
     * Removes for good every note that was deleted a month ago or earlier and
     * returns how many. Each note is deleted on its own, so its solutions go
     * with it (see IsEntry).
     */
    public function deleteArchivedNotes(): int
    {
        $deleted = 0;

        Note::onlyTrashed()
            ->where('deleted_at', '<=', now()->subMonths(self::MONTHS_IN_ARCHIVE))
            ->chunkById(200, function ($notes) use (&$deleted): void {
                foreach ($notes as $note) {
                    $note->forceDelete();
                    $deleted++;
                }
            });

        return $deleted;
    }
}
