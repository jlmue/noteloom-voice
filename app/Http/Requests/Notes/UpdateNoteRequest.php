<?php

namespace App\Http\Requests\Notes;

class UpdateNoteRequest extends StoreNoteRequest
{
    /**
     * Only the owner may change a note.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('note'));
    }
}
