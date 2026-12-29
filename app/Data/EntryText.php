<?php

namespace App\Data;

use App\Contracts\EntryInterface;
use Illuminate\Support\Str;

/**
 * The title and text of a note or a task in one language.
 */
final readonly class EntryText
{
    public function __construct(
        public string $title,
        public string $content,
    ) {}

    /**
     * Build a text from what Claude or the transcript gave, fitted to the limits of an entry.
     */
    public static function fromWrittenText(string $title, string $content): self
    {
        return new self(
            title: Str::substr(Str::squish($title), 0, EntryInterface::TITLE_MAX_LENGTH),
            content: Str::substr(trim($content), 0, EntryInterface::CONTENT_MAX_LENGTH),
        );
    }

    /**
     * The text the entry shows right now: in the current language, or the first language it has.
     */
    public static function fromEntry(EntryInterface $entry): self
    {
        return new self($entry->title, $entry->content);
    }

    public function equals(self $other): bool
    {
        return $this->title === $other->title && $this->content === $other->content;
    }

    /**
     * @return array{title: string, content: string}
     */
    public function toAttributes(): array
    {
        return ['title' => $this->title, 'content' => $this->content];
    }
}
