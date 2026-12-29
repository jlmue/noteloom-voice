<?php

namespace App\Jobs;

use App\Actions\Solutions\QueueSolutionTranslationAction;
use App\Contracts\SolutionFinderInterface;
use App\Enums\SolutionStatusEnum;
use App\Models\SolutionMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Lets Claude answer a follow-up question in the chat of a solution.
 */
class AnswerFollowUpJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public SolutionMessage $reply) {}

    public function handle(SolutionFinderInterface $finder, QueueSolutionTranslationAction $queueTranslation): void
    {
        $draft = $finder->answerFollowUp($this->reply->solution);

        $this->reply->update([
            'status' => SolutionStatusEnum::Found,
            'content' => $draft->content,
            'sources' => $draft->sources,
        ]);

        $queueTranslation->queueTranslation($this->reply);
    }

    /**
     * Laravel has logged the reason; the user sees that the reply failed.
     */
    public function failed(?Throwable $exception): void
    {
        $this->reply->update(['status' => SolutionStatusEnum::Failed]);
    }
}
