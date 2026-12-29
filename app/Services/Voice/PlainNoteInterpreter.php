<?php

namespace App\Services\Voice;

use App\Contracts\NoteInterpreterInterface;
use App\Data\ContentTranslation;
use App\Data\EntryText;
use App\Data\EntryTranslation;
use App\Data\NoteDraft;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Writes a note without AI: the transcript is the text, its first words are the title.
 *
 * Used when no Claude API key is set and as the safety net when Claude fails.
 * It cannot work out a due date and cannot translate, so the note is saved
 * in the language the user has picked.
 */
final readonly class PlainNoteInterpreter implements NoteInterpreterInterface
{
    private const int TITLE_WORDS = 8;

    public function interpretTranscript(string $transcript, CarbonImmutable $today, string $locale): NoteDraft
    {
        return new NoteDraft(
            texts: [$locale => EntryText::fromWrittenText(Str::words($transcript, self::TITLE_WORDS, '…'), $transcript)],
            dueDate: null,
            isAiWritten: false,
        );
    }

    public function translateText(EntryText $text): ?EntryTranslation
    {
        return null;
    }

    public function translateContent(string $content): ?ContentTranslation
    {
        return null;
    }
}
