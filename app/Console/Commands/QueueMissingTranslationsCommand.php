<?php

namespace App\Console\Commands;

use App\Actions\Translations\QueueMissingTranslationsAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('entries:translate-missing')]
#[Description('Queue a translation by Claude for every note and task that lacks a language, for users with an API key')]
class QueueMissingTranslationsCommand extends Command
{
    public function handle(QueueMissingTranslationsAction $queueMissingTranslations): int
    {
        $queued = $queueMissingTranslations->queueMissingTranslations();

        $this->info("Queued {$queued} translations.");

        return self::SUCCESS;
    }
}
