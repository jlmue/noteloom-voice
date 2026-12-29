<?php

namespace App\Http\Requests\Calendar;

use App\Data\CalendarCredentials;
use App\Enums\CalendarProviderEnum;
use App\Services\Calendar\CalDavUrlGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SaveCalendarConnectionRequest extends FormRequest
{
    /** Printable ASCII without spaces: what Google and Microsoft issue as a secret. */
    private const string SECRET_PATTERN = 'regex:/^[\x21-\x7E]+$/';

    /**
     * Every provider has its own fields; what belongs to another is not accepted.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return match ($this->provider()) {
            CalendarProviderEnum::Google => [
                'client_id' => ['required', 'string', 'min:20', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/', 'ends_with:.apps.googleusercontent.com'],
                'client_secret' => ['required', 'string', 'min:8', 'max:255', self::SECRET_PATTERN],
            ],
            CalendarProviderEnum::Outlook => [
                'client_id' => ['required', 'string', 'uuid'],
                'client_secret' => ['required', 'string', 'min:8', 'max:255', self::SECRET_PATTERN],
                'tenant' => ['nullable', 'string', 'min:3', 'max:64', 'regex:/^[A-Za-z0-9.-]+$/'],
            ],
            CalendarProviderEnum::Synology => [
                'server_url' => ['required', 'string', 'max:500', 'url:http,https', $this->allowedAddressRule()],
                'username' => ['required', 'string', 'min:1', 'max:255'],
                'password' => ['required', 'string', 'min:1', 'max:255'],
            ],
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.regex' => __('This does not look like a Google client ID. It ends with “.apps.googleusercontent.com”.'),
            'client_id.ends_with' => __('This does not look like a Google client ID. It ends with “.apps.googleusercontent.com”.'),
            'client_id.uuid' => __('This does not look like an application (client) ID from Microsoft Entra.'),
            'client_secret.regex' => __('A client secret contains no spaces.'),
            'tenant.regex' => __('The tenant is “common”, a tenant ID or a domain.'),
        ];
    }

    public function provider(): CalendarProviderEnum
    {
        $provider = $this->route('provider');

        return $provider instanceof CalendarProviderEnum ? $provider : abort(404);
    }

    public function toCredentials(): CalendarCredentials
    {
        return new CalendarCredentials(
            clientId: $this->validated('client_id'),
            clientSecret: $this->validated('client_secret'),
            tenant: $this->provider() === CalendarProviderEnum::Outlook
                ? ($this->validated('tenant') ?? config()->string('calendar.outlook.default_tenant'))
                : null,
            serverUrl: $this->validated('server_url'),
            username: $this->validated('username'),
            password: $this->validated('password'),
        );
    }

    /**
     * The server calls this address later, so it must not point at itself.
     */
    private function allowedAddressRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! app(CalDavUrlGuard::class)->isAllowed($value)) {
                $fail(__('This address cannot be used for a calendar.'));
            }
        };
    }
}
