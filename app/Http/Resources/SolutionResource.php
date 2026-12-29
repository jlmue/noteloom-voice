<?php

namespace App\Http\Resources;

use App\Models\Solution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The shape of a solution in the frontend, see resources/js/types/notes.ts.
 *
 * @mixin Solution
 */
class SolutionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'content' => $this->contentIn(app()->getLocale()),
            'sources' => $this->sources ?? [],
            'messages' => SolutionMessageResource::collection($this->messages),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
