<?php

namespace App\Console\Commands;

use App\Actions\Tasks\ArchiveFinishedTasksAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tasks:archive-finished')]
#[Description('Archive (soft delete) every task that was completed a week ago or earlier')]
class ArchiveFinishedTasksCommand extends Command
{
    public function handle(ArchiveFinishedTasksAction $archiveFinishedTasks): int
    {
        $archived = $archiveFinishedTasks->archiveFinishedTasks();

        $this->info("Archived {$archived} finished tasks.");

        return self::SUCCESS;
    }
}
