<?php

namespace App\Http\Requests\Entries;

use App\Data\EntryFilters;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The filters of a list. The Notes page and the Tasks page share them.
 */
class IndexEntriesRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'important' => ['nullable', 'boolean'],
            'date' => ['nullable', 'string', 'date_format:Y-m-d'],
            // The browser's time zone, so "written on this day" means the user's day.
            'timezone' => ['nullable', 'string', 'max:64', 'timezone:all'],
            'solution' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }

    public function toFilters(): EntryFilters
    {
        return new EntryFilters(
            search: $this->validated('search'),
            importantOnly: $this->boolean('important'),
            writtenOn: $this->writtenOn(),
            withSolutionOnly: $this->boolean('solution'),
        );
    }

    private function writtenOn(): ?CarbonImmutable
    {
        $date = $this->validated('date');

        if ($date === null) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $date, $this->validated('timezone'));
    }
}
