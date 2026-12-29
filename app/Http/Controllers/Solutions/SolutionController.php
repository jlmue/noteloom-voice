<?php

namespace App\Http\Controllers\Solutions;

use App\Actions\Solutions\DeleteSolutionAction;
use App\Actions\Solutions\RequestSolutionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Solutions\IndexSolutionsRequest;
use App\Http\Requests\Solutions\StoreSolutionRequest;
use App\Http\Resources\SolutionResource;
use App\Models\Solution;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response as HttpStatus;

/**
 * The solutions of a note or a task, as JSON the browser polls while a search runs on the queue.
 */
class SolutionController extends Controller
{
    public function index(IndexSolutionsRequest $request): AnonymousResourceCollection
    {
        return SolutionResource::collection($request->entry()->solutions()->with('messages')->latest('id')->get());
    }

    public function store(StoreSolutionRequest $request, RequestSolutionAction $requestSolution): JsonResponse
    {
        $solution = $requestSolution->requestSolution($request->entry());

        return SolutionResource::make($solution)->response()->setStatusCode(HttpStatus::HTTP_ACCEPTED);
    }

    public function destroy(Solution $solution, DeleteSolutionAction $deleteSolution): Response
    {
        Gate::authorize('delete', $solution);

        $deleteSolution->deleteSolution($solution);

        return response()->noContent();
    }
}
