<?php

namespace App\Data;

/**
 * How the timeline is narrowed down: to some users, to important tasks, to tasks not yet done.
 */
final readonly class TimelineFilters
{
    /**
     * @param  list<int>  $userIds  The users whose lanes are shown; empty shows everyone.
     */
    public function __construct(
        public array $userIds = [],
        public bool $importantOnly = false,
        public bool $openOnly = false,
    ) {}

    /**
     * The filters as the page shows them in its controls.
     *
     * @return array{users: list<int>, important: bool, open: bool}
     */
    public function toArray(): array
    {
        return [
            'users' => $this->userIds,
            'important' => $this->importantOnly,
            'open' => $this->openOnly,
        ];
    }
}
