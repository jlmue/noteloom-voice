<?php

namespace App\Http\Requests\Settings;

use App\Enums\EntryKindEnum;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexArchiveRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['nullable', 'string', Rule::enum(EntryKindEnum::class)],
        ];
    }

    /**
     * Which half of the archive to show; the tasks without a choice.
     */
    public function kind(): EntryKindEnum
    {
        return EntryKindEnum::tryFrom((string) $this->validated('kind')) ?? EntryKindEnum::Task;
    }
}
