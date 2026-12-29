<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A lane of the task timeline, or without tasks a person to filter it by, see resources/js/types/users.ts.
 *
 * @mixin User
 */
class TimelineUserResource extends JsonResource
{
    /**
     * Only the public face of the user, never their email or account data.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'avatar' => $this->avatar,
            'tasks' => $this->whenLoaded('tasks', fn (): array => TaskResource::collection($this->tasks)->resolve($request)),
        ];
    }
}
