<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * Everything a user can set on a task, whether it was typed or spoken.
 */
final readonly class TaskData
{
    /**
     * @param  array<string, EntryText>  $texts  title and text keyed by locale
     */
    public function __construct(
        public array $texts,
        public bool $isImportant,
        public ?CarbonImmutable $dueDate = null,
    ) {}

    /**
     * @return array<string, array{title: string, content: string}> keyed by locale, as the entry models fill them
     */
    public function textAttributes(): array
    {
        return array_map(fn (EntryText $text): array => $text->toAttributes(), $this->texts);
    }

    /**
     * Everything but the texts.
     *
     * @return array<string, mixed>
     */
    public function toAttributes(): array
    {
        return [
            'is_important' => $this->isImportant,
            'due_date' => $this->dueDate,
        ];
    }
}
