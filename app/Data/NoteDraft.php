<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * A note as an interpreter wrote it from a transcript, before it is saved.
 */
final readonly class NoteDraft
{
    /**
     * @param  array<string, EntryText>  $texts  title and text keyed by locale, at least one
     */
    public function __construct(
        public array $texts,
        public ?CarbonImmutable $dueDate,
        public bool $isAiWritten,
    ) {}

    public function hasDueDate(): bool
    {
        return $this->dueDate !== null;
    }
}
