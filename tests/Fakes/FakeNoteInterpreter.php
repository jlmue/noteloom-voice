<?php

namespace Tests\Fakes;

use App\Contracts\NoteInterpreterInterface;
use App\Data\ContentTranslation;
use App\Data\EntryText;
use App\Data\EntryTranslation;
use App\Data\NoteDraft;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Stands in for Claude: returns a fixed draft and fixed translations, or throws a fixed failure.
 */
final class FakeNoteInterpreter implements NoteInterpreterInterface
{
    public ?CarbonImmutable $receivedToday = null;

    public ?string $receivedLocale = null;

    /** @var list<EntryText> */
    public array $translatedTexts = [];

    /** @var list<string> */
    public array $translatedContents = [];

    /** What a solution or chat message translates into; none means the interpreter cannot translate. */
    public ?ContentTranslation $contentTranslation = null;

    /**
     * @param  array<string, EntryText>|Throwable  $translations  none means the interpreter cannot translate
     * @param  string  $writtenLocale  the language it says a typed text is written in
     */
    public function __construct(
        private readonly NoteDraft|Throwable $result,
        private readonly array|Throwable $translations = [],
        private readonly string $writtenLocale = 'de',
    ) {}

    public function interpretTranscript(string $transcript, CarbonImmutable $today, string $locale): NoteDraft
    {
        $this->receivedToday = $today;
        $this->receivedLocale = $locale;

        if ($this->result instanceof Throwable) {
            throw $this->result;
        }

        return $this->result;
    }

    public function translateText(EntryText $text): ?EntryTranslation
    {
        $this->translatedTexts[] = $text;

        if ($this->translations instanceof Throwable) {
            throw $this->translations;
        }

        return $this->translations === [] ? null : new EntryTranslation($this->writtenLocale, $this->translations);
    }

    public function translateContent(string $content): ?ContentTranslation
    {
        $this->translatedContents[] = $content;

        return $this->contentTranslation;
    }
}
