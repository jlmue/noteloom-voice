<?php

namespace App\Actions\Solutions;

use App\Models\Solution;
use App\Models\SolutionMessage;

final readonly class QueueMissingSolutionTranslationsAction
{
    public function __construct(private QueueSolutionTranslationAction $queueTranslation) {}

    /**
     * Lets Claude write every finished solution and chat message that is not translated yet.
     * Each translation is billed to the owner's own key; owners without one are left out.
     *
     * @return int how many translations were queued
     */
    public function queueMissingTranslations(): int
    {
        $queued = 0;

        Solution::query()->found()->whereNull('locale')->each(function (Solution $solution) use (&$queued): void {
            $queued += (int) $this->queueTranslation->queueTranslation($solution);
        });

        SolutionMessage::query()->postable()->whereNull('locale')->each(function (SolutionMessage $message) use (&$queued): void {
            $queued += (int) $this->queueTranslation->queueTranslation($message);
        });

        return $queued;
    }
}
