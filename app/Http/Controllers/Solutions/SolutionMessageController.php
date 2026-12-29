<?php

namespace App\Http\Controllers\Solutions;

use App\Actions\Solutions\AskFollowUpAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solutions\StoreSolutionMessageRequest;
use App\Http\Resources\SolutionResource;
use App\Models\Solution;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response as HttpStatus;

/**
 * The chat that follows a solution. Claude answers on the queue, so this
 * returns the solution with the question and an empty reply at once.
 */
class SolutionMessageController extends Controller
{
    public function store(StoreSolutionMessageRequest $request, Solution $solution, AskFollowUpAction $askFollowUp): JsonResponse
    {
        $solution = $askFollowUp->askFollowUp($solution, $request->string('content')->trim()->value());

        return SolutionResource::make($solution)->response()->setStatusCode(HttpStatus::HTTP_ACCEPTED);
    }
}
