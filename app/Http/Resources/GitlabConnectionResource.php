<?php

namespace App\Http\Resources;

use App\Models\GitlabConnection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The GitLab connection for the profile page, see resources/js/types/gitlab.ts.
 * It tells that a token is saved, never what it is.
 *
 * @mixin GitlabConnection
 */
class GitlabConnectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'base_url' => $this->base_url,
            'project' => $this->project,
            'has_token' => true,
            'is_enabled' => $this->is_enabled,
            'last_synced_at' => $this->last_synced_at?->toIso8601String(),
            'last_error' => $this->last_error?->value,
            'last_error_label' => $this->last_error?->label(),
        ];
    }
}
