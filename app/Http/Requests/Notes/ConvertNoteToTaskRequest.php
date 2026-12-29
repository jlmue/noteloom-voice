<?php

namespace App\Http\Requests\Notes;

use App\Concerns\EntryValidationRules;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ConvertNoteToTaskRequest extends FormRequest
{
    use EntryValidationRules;

    /**
     * Only the owner may make a note a task.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('note'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'due_date' => $this->dueDateRules(),
        ];
    }

    public function dueDate(): ?CarbonImmutable
    {
        return $this->validatedDueDate();
    }
}
