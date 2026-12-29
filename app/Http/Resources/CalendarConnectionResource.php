<?php

namespace App\Http\Resources;

use App\Models\CalendarConnection;
use App\Services\Calendar\CalendarOAuthService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The state of one calendar connection for the profile page, see
 * resources/js/types/calendar.ts. It tells whether credentials are saved,
 * never what they are.
 *
 * @mixin CalendarConnection
 */
class CalendarConnectionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'provider' => $this->provider->value,
            'has_credentials' => $this->exists,
            'is_connected' => $this->isConnected(),
            'connected_at' => $this->connected_at?->toIso8601String(),
            'last_error' => $this->last_error?->value,
            'last_error_label' => $this->last_error?->label(),
            'redirect_uri' => $this->provider->usesOAuth()
                ? app(CalendarOAuthService::class)->redirectUri($this->provider)
                : null,
        ];
    }
}
