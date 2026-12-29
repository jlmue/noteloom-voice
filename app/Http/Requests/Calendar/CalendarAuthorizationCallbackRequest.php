<?php

namespace App\Http\Requests\Calendar;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What Google or Microsoft append to the redirect URI after the consent page.
 */
class CalendarAuthorizationCallbackRequest extends FormRequest
{
    public const int STATE_LENGTH = 40;

    public const string STATE_SESSION_KEY = 'calendar_oauth_state';

    /**
     * Either a code (consent given) or an error (declined) comes back.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'state' => ['required', 'string', 'size:'.self::STATE_LENGTH, 'alpha_num:ascii'],
            'code' => ['required_without:error', 'nullable', 'string', 'min:1', 'max:4096'],
            'error' => ['nullable', 'string', 'min:1', 'max:100'],
        ];
    }

    /**
     * The state proves that this browser started the flow. It is used once.
     */
    public function hasValidState(string $provider): bool
    {
        $expected = $this->session()->pull(self::STATE_SESSION_KEY.'.'.$provider);

        return is_string($expected) && hash_equals($expected, $this->string('state')->toString());
    }

    public function code(): ?string
    {
        return $this->filled('error') ? null : $this->string('code')->toString();
    }

    /**
     * A malformed callback has no form to return to: back to the profile.
     */
    protected function getRedirectUrl(): string
    {
        return route('profile.edit');
    }
}
