<?php

namespace App\Http\Controllers\Recordings;

use App\Actions\Recordings\StoreRecordingAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recordings\StoreRecordingRequest;
use App\Http\Resources\RecordingResource;
use App\Models\Recording;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * A recording becomes a note or a task on the queue. The browser uploads it
 * here and then asks how far it is, so both answers are JSON and not pages.
 */
class RecordingController extends Controller
{
    public function store(StoreRecordingRequest $request, StoreRecordingAction $storeRecording): JsonResponse
    {
        $recording = $storeRecording->storeRecording($request->user(), $request->recording(), $request->recordedOn());

        return RecordingResource::make($recording->refresh())->response()->setStatusCode(Response::HTTP_ACCEPTED);
    }

    public function show(Recording $recording): RecordingResource
    {
        Gate::authorize('view', $recording);

        return RecordingResource::make($recording);
    }
}
