<?php

namespace App\Console\Commands;

use App\Actions\Gitlab\SyncNextTasksToGitlabAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('gitlab:sync-next-task')]
#[Description('Sync one task per user to GitLab: its issue, its solution and the chat as comments')]
class SyncNextTaskToGitlabCommand extends Command
{
    /**
     * A GitLab that fails is no failure of the command: the error is shown
     * in the user's profile and the next run tries again.
     */
    public function handle(SyncNextTasksToGitlabAction $syncNextTasks): int
    {
        $synced = $syncNextTasks->syncNextTasks();

        $this->info("Synced {$synced} tasks to GitLab.");

        return self::SUCCESS;
    }
}
