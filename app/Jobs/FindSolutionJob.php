<?php

namespace App\Jobs;

use App\Actions\Solutions\QueueSolutionTranslationAction;
use App\Contracts\SolutionFinderInterface;
use App\Enums\SolutionStatusEnum;
use App\Models\Solution;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Lets Claude search the web for one solution and saves what it found.
 */
class FindSolutionJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public Solution $solution) {}

    public function handle(SolutionFinderInterface $finder, QueueSolutionTranslationAction $queueTranslation): void
    {
        $draft = $finder->findSolutionFor($this->solution->solvable);

        $this->solution->update([
            'status' => SolutionStatusEnum::Found,
            'content' => $draft->content,
            'sources' => $draft->sources,
        ]);

        $queueTranslation->queueTranslation($this->solution);
    }

    /**
     * Laravel has logged the reason; the user sees that the search failed.
     */
    public function failed(?Throwable $exception): void
    {
        $this->solution->update(['status' => SolutionStatusEnum::Failed]);
    }
}
