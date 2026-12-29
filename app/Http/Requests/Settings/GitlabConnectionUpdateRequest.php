<?php

namespace App\Http\Requests\Settings;

use App\Data\GitlabConnectionData;
use App\Models\GitlabConnection;
use App\Services\Calendar\CalDavUrlGuard;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GitlabConnectionUpdateRequest extends FormRequest
{
    /** A numeric project ID, or a full path such as "group/subgroup/project". */
    private const string PROJECT_PATTERN = 'regex:/^(?:[1-9][0-9]{0,18}|[A-Za-z0-9_][A-Za-z0-9_.-]*(?:\/[A-Za-z0-9_][A-Za-z0-9_.-]*)+)$/';

    /** Host and an optional path: no credentials, no query, no fragment. */
    private const string BASE_URL_PATTERN = 'regex:/^https:\/\/[^\s\/?#@\\\\]+(?:\/[^\s?#@\\\\]*)?$/i';

    /** What GitLab issues as a token: letters, digits, dot, dash and underscore. */
    private const string TOKEN_PATTERN = 'regex:/^[A-Za-z0-9._-]+$/';

    /**
     * A trailing slash is no part of the address the connection is compared by.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('base_url'))) {
            $this->merge(['base_url' => rtrim(trim($this->input('base_url')), '/')]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'base_url' => ['required', 'string', 'max:255', 'url:https', self::BASE_URL_PATTERN, $this->allowedAddressRule()],
            'project' => ['required', 'string', 'max:255', self::PROJECT_PATTERN],
            'token' => [Rule::requiredIf($this->needsToken()), 'nullable', 'string', 'min:20', 'max:255', self::TOKEN_PATTERN],
            'is_enabled' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'base_url.url' => __('The address of your GitLab starts with “https://”.'),
            'base_url.regex' => __('The address of your GitLab starts with “https://”.'),
            'project.regex' => __('Enter the project ID or the full path of the project, for example “group/project”.'),
            'token.required' => $this->savedConnection() === null
                ? __('Enter an access token with the scope “api”.')
                : __('Enter the access token again when you change the address.'),
            'token.min' => __('This does not look like a GitLab access token.'),
            'token.regex' => __('This does not look like a GitLab access token.'),
        ];
    }

    public function toConnectionData(): GitlabConnectionData
    {
        return new GitlabConnectionData(
            baseUrl: $this->string('base_url')->toString(),
            project: $this->string('project')->toString(),
            token: $this->validated('token'),
            isEnabled: $this->boolean('is_enabled'),
        );
    }

    /**
     * The saved token may be kept, but only for the address it was saved
     * for: whoever changes the address must know the token, so a saved token
     * is never sent to another server.
     */
    private function needsToken(): bool
    {
        $connection = $this->savedConnection();

        return $connection === null || $connection->base_url !== $this->input('base_url');
    }

    private function savedConnection(): ?GitlabConnection
    {
        return $this->user()?->gitlabConnection()->first();
    }

    /**
     * The server calls this address later, so it must not point at itself.
     */
    private function allowedAddressRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! app(CalDavUrlGuard::class)->isAllowed($value)) {
                $fail(__('This address cannot be used for GitLab.'));
            }
        };
    }
}
