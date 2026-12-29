<?php

namespace App\Actions\Solutions;

use App\Jobs\TranslateSolutionContentJob;
use App\Models\Solution;
use App\Models\SolutionMessage;

final readonly class QueueSolutionTranslationAction
{
    /**
     * Lets Claude write a finished solution or chat message in the other languages, billed to the owner's key.
     *
     * @return bool whether a translation was queued
     */
    public function queueTranslation(Solution|SolutionMessage $text): bool
    {
        if ($text->content === null || $text->isTranslated() || ! $text->owner()?->canUseClaude()) {
            return false;
        }

        TranslateSolutionContentJob::dispatch($text);

        return true;
    }
}
