<?php

namespace App\Http\Requests\Tasks;

use App\Concerns\EntryValidationRules;
use App\Data\EntryText;
use App\Data\TaskData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTaskRequest extends FormRequest
{
    use EntryValidationRules;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...$this->entryRules(),
            'due_date' => $this->dueDateRules(),
        ];
    }

    /**
     * The title and text are in the language the user has picked.
     */
    public function toTaskData(): TaskData
    {
        return new TaskData(
            texts: [app()->getLocale() => new EntryText($this->validated('title'), $this->validated('content'))],
            isImportant: $this->boolean('is_important'),
            dueDate: $this->validatedDueDate(),
        );
    }
}
