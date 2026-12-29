<?php

namespace App\Console\Commands;

use App\Actions\Solutions\QueueMissingSolutionsAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('solutions:queue-missing')]
#[Description('Queue a web search by Claude for every note and open task without a solution')]
class QueueMissingSolutionsCommand extends Command
{
    public function handle(QueueMissingSolutionsAction $queueMissingSolutions): int
    {
        $queued = $queueMissingSolutions->queueMissingSolutions();

        $this->info("Queued {$queued} solution searches.");

        return self::SUCCESS;
    }
}
