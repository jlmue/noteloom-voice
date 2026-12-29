<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DailySolutionLimitUpdateRequest extends FormRequest
{
    public const int HIGHEST_LIMIT = 50;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'daily_solution_limit' => ['required', 'integer', 'min:0', 'max:'.self::HIGHEST_LIMIT],
        ];
    }

    public function limit(): int
    {
        return $this->integer('daily_solution_limit');
    }
}
