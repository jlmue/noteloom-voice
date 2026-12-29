<?php

namespace App\Http\Resources;

use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The shape of a note in the frontend, see resources/js/types/notes.ts.
 *
 * @mixin Note
 */
class NoteResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'is_important' => $this->is_important,
            'created_at' => $this->created_at?->toIso8601String(),
            'archived_at' => $this->deleted_at?->toIso8601String(),
        ];
    }
}
