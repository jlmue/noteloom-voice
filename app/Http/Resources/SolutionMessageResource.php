<?php

namespace App\Http\Resources;

use App\Models\SolutionMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The shape of a chat message in the frontend, see resources/js/types/notes.ts.
 *
 * @mixin SolutionMessage
 */
class SolutionMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role->value,
            'status' => $this->status->value,
            'content' => $this->contentIn(app()->getLocale()),
            'sources' => $this->sources ?? [],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
