<?php

use App\Console\Commands\ArchiveFinishedTasksCommand;
use App\Console\Commands\DeleteArchivedNotesCommand;
use App\Console\Commands\QueueMissingSolutionsCommand;
use App\Console\Commands\SyncNextTaskToGitlabCommand;
use App\Models\Recording;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Every day: a web search by Claude for each note and open task without a solution.
Schedule::command(QueueMissingSolutionsCommand::class)
    ->dailyAt(config()->string('solutions.daily.time'))
    ->when(fn (): bool => config()->boolean('solutions.daily.enabled'))
    ->withoutOverlapping();

// Every day: archive the tasks that were completed a week ago or earlier.
Schedule::command(ArchiveFinishedTasksCommand::class)->daily();

// Every day: remove for good the notes that were deleted a month ago or earlier.
Schedule::command(DeleteArchivedNotesCommand::class)->daily();

// Every minute: one task per user goes to GitLab, for the users who switched the sync on in their profile.
// A run that hangs frees the lock after ten minutes.
Schedule::command(SyncNextTaskToGitlabCommand::class)->everyMinute()->withoutOverlapping(10);

// Every day: remove recordings whose result was fetched long ago, see Recording::prunable().
Schedule::command('model:prune', ['--model' => [Recording::class]])->daily();
