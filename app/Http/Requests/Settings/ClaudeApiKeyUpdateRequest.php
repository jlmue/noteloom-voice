<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ClaudeApiKeyUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'api_key' => ['required', 'string', 'min:20', 'max:255', 'starts_with:sk-ant-', 'regex:/^[A-Za-z0-9_-]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $message = __('This does not look like a Claude API key. It starts with “sk-ant-”.');

        return [
            'api_key.min' => $message,
            'api_key.starts_with' => $message,
            'api_key.regex' => $message,
        ];
    }

    public function apiKey(): string
    {
        return $this->string('api_key')->toString();
    }
}
