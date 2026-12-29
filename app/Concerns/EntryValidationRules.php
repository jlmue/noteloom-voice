<?php

namespace App\Concerns;

use App\Contracts\EntryInterface;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * The rules notes and tasks share, so every form that writes one agrees on them.
 */
trait EntryValidationRules
{
    /**
     * What a note and a task both have: title, text and the important mark.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function entryRules(): array
    {
        return [
            'title' => ['required', 'string', 'min:1', 'max:'.EntryInterface::TITLE_MAX_LENGTH],
            'content' => ['required', 'string', 'min:1', 'max:'.EntryInterface::CONTENT_MAX_LENGTH],
            'is_important' => ['required', 'boolean'],
        ];
    }

    /**
     * The due date of a task, which is optional.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function dueDateRules(): array
    {
        return ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'];
    }

    protected function validatedDueDate(): ?CarbonImmutable
    {
        $dueDate = $this->validated('due_date');

        return $dueDate === null ? null : CarbonImmutable::createFromFormat('!Y-m-d', $dueDate);
    }
}
