<?php

namespace App\Console\Commands;

use App\Actions\Solutions\QueueMissingSolutionTranslationsAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solutions:translate-missing')]
#[Description('Queue a translation by Claude for every solution and chat message that has only its own language, billed to each owner\'s key')]
class QueueMissingSolutionTranslationsCommand extends Command
{
    public function handle(QueueMissingSolutionTranslationsAction $queueMissingTranslations): int
    {
        $queued = $queueMissingTranslations->queueMissingTranslations();

        $this->info("Queued {$queued} translations.");

        return self::SUCCESS;
    }
}
