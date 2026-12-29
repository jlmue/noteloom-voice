<?php

namespace App\Http\Requests\Entries;

use App\Contracts\EntryInterface;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A request about one note or one task, named by its route:
 * notes/{note}/… or tasks/{task}/…
 */
abstract class EntryRequest extends FormRequest
{
    /**
     * Only the owner may see or change what belongs to an entry.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->entry());
    }

    public function entry(): EntryInterface
    {
        $entry = $this->route('note') ?? $this->route('task');

        abort_unless($entry instanceof EntryInterface, 404);

        return $entry;
    }
}
