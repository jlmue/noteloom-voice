<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * How the list of notes or tasks is narrowed down.
 */
final readonly class EntryFilters
{
    /**
     * @param  CarbonImmutable|null  $writtenOn  The day the entry was written, in the user's time zone.
     */
    public function __construct(
        public ?string $search = null,
        public bool $importantOnly = false,
        public ?CarbonImmutable $writtenOn = null,
        public bool $withSolutionOnly = false,
    ) {}

    public function hasSearch(): bool
    {
        return $this->search !== null && $this->search !== '';
    }

    /**
     * The filters as the page shows them in its controls.
     *
     * @return array{search: string, important: bool, date: string, solution: bool}
     */
    public function toArray(): array
    {
        return [
            'search' => $this->search ?? '',
            'important' => $this->importantOnly,
            'date' => $this->writtenOn?->toDateString() ?? '',
            'solution' => $this->withSolutionOnly,
        ];
    }
}
