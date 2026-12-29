<?php

namespace App\Contracts;

use App\Data\SolutionDraft;
use App\Exceptions\SolutionSearchFailedException;
use App\Models\Solution;

interface SolutionFinderInterface
{
    /**
     * Search the web for a solution to the note or task.
     *
     * @throws SolutionSearchFailedException
     */
    public function findSolutionFor(EntryInterface $entry): SolutionDraft;

    /**
     * Answer the newest question in the chat of a solution. Claude gets the
     * entry, the solution and the chat so far, so it keeps the context.
     *
     * @throws SolutionSearchFailedException
     */
    public function answerFollowUp(Solution $solution): SolutionDraft;
}
