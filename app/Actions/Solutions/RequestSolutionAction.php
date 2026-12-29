<?php

namespace App\Actions\Solutions;

use App\Contracts\EntryInterface;
use App\Jobs\FindSolutionJob;
use App\Models\Solution;

final readonly class RequestSolutionAction
{
    /**
     * Save an empty solution right away and let the queue fill it. A web
     * search takes up to a minute or two, so the request does not wait for it.
     */
    public function requestSolution(EntryInterface $entry): Solution
    {
        $solution = $entry->solutions()->create();

        FindSolutionJob::dispatch($solution);

        return $solution->refresh();
    }
}
