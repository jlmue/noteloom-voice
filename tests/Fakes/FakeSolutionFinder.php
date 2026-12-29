<?php

namespace Tests\Fakes;

use App\Contracts\EntryInterface;
use App\Contracts\SolutionFinderInterface;
use App\Data\SolutionDraft;
use App\Models\Solution;
use Throwable;

/**
 * Answers every search with the same draft, or fails with the given exception.
 */
final class FakeSolutionFinder implements SolutionFinderInterface
{
    /** @var list<string> the notes and tasks that were searched for, as "note:1" or "task:1" */
    public array $searchedEntries = [];

    public function __construct(private readonly SolutionDraft|Throwable $result) {}

    public function answerFollowUp(Solution $solution): SolutionDraft
    {
        return $this->findSolutionFor($solution->solvable);
    }

    public function findSolutionFor(EntryInterface $entry): SolutionDraft
    {
        $this->searchedEntries[] = "{$entry->kind()->value}:{$entry->id}";

        if ($this->result instanceof Throwable) {
            throw $this->result;
        }

        return $this->result;
    }
}
