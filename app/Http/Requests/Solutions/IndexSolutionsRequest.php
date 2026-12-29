<?php

namespace App\Http\Requests\Solutions;

use App\Http\Requests\Entries\EntryRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class IndexSolutionsRequest extends EntryRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
