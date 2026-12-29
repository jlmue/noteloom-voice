<?php

namespace App\Http\Requests\Tasks;

use App\Data\TimelineFilters;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class IndexTimelineRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2100-12-31'],
            'users' => ['nullable', 'array', 'max:50'],
            'users.*' => ['required', 'integer', 'distinct', 'exists:users,id'],
            'important' => ['nullable', 'boolean'],
            'open' => ['nullable', 'boolean'],
        ];
    }

    /**
     * The Monday the timeline starts on: of the chosen day's week, or of this week without a choice.
     */
    public function firstDay(): CarbonImmutable
    {
        $from = $this->validated('from');
        $day = $from === null ? CarbonImmutable::today() : CarbonImmutable::createFromFormat('!Y-m-d', $from);

        return $day->startOfWeek();
    }

    public function toFilters(): TimelineFilters
    {
        /** @var list<int|string> $userIds */
        $userIds = $this->validated('users') ?? [];

        return new TimelineFilters(
            userIds: array_map(intval(...), $userIds),
            importantOnly: $this->boolean('important'),
            openOnly: $this->boolean('open'),
        );
    }
}
