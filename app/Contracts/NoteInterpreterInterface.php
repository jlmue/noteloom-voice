<?php

namespace App\Contracts;

use App\Data\ContentTranslation;
use App\Data\EntryText;
use App\Data\EntryTranslation;
use App\Data\NoteDraft;
use App\Exceptions\NoteInterpretationFailedException;
use Carbon\CarbonImmutable;

interface NoteInterpreterInterface
{
    /**
     * Write a note from a spoken transcript, in every language the interpreter can.
     *
     * Relative due dates such as "tomorrow" are resolved against $today,
     * which is the day in the speaker's own time zone. $locale is the language
     * the user has picked; the draft always has a text in it.
     *
     * @throws NoteInterpretationFailedException when no draft could be written
     */
    public function interpretTranscript(string $transcript, CarbonImmutable $today, string $locale): NoteDraft;

    /**
     * Write a typed or edited title and text in every language of the app,
     * and tell which language it was written in.
     *
     * @return EntryTranslation|null null when the interpreter cannot translate
     *
     * @throws NoteInterpretationFailedException when no translation could be written
     */
    public function translateText(EntryText $text): ?EntryTranslation;

    /**
     * Write a solution or a chat message in every language of the app, and
     * tell which language it was written in.
     *
     * @return ContentTranslation|null null when the interpreter cannot translate
     *
     * @throws NoteInterpretationFailedException when no translation could be written
     */
    public function translateContent(string $content): ?ContentTranslation;
}
