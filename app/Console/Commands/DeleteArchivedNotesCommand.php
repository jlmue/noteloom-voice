<?php

namespace App\Console\Commands;

use App\Actions\Notes\DeleteArchivedNotesAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('notes:delete-archived')]
#[Description('Remove for good every note that was deleted (archived) a month ago or earlier')]
class DeleteArchivedNotesCommand extends Command
{
    public function handle(DeleteArchivedNotesAction $deleteArchivedNotes): int
    {
        $deleted = $deleteArchivedNotes->deleteArchivedNotes();

        $this->info("Deleted {$deleted} archived notes for good.");

        return self::SUCCESS;
    }
}
