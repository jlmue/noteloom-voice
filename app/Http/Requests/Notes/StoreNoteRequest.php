<?php

namespace App\Http\Requests\Notes;

use App\Concerns\EntryValidationRules;
use App\Data\EntryText;
use App\Data\NoteData;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreNoteRequest extends FormRequest
{
    use EntryValidationRules;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->entryRules();
    }

    /**
     * The title and text are in the language the user has picked.
     */
    public function toNoteData(): NoteData
    {
        return new NoteData(
            texts: [app()->getLocale() => new EntryText($this->validated('title'), $this->validated('content'))],
            isImportant: $this->boolean('is_important'),
        );
    }
}
