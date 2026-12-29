<?php

namespace App\Actions\Solutions;

use App\Models\Solution;

final readonly class DeleteSolutionAction
{
    public function deleteSolution(Solution $solution): void
    {
        $solution->delete();
    }
}
