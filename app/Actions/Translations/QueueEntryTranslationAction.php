<?php

namespace App\Actions\Translations;

use App\Contracts\EntryInterface;
use App\Data\EntryText;
use App\Jobs\TranslateEntryJob;
use Illuminate\Database\Eloquent\Model;

final readonly class QueueEntryTranslationAction
{
    /**
     * Lets Claude write the languages an entry still lacks. That takes the
     * owner's API key; without one the entry shows the language it has.
     */
    public function queueTranslation(EntryInterface&Model $entry): void
    {
        $translation = $entry->getTranslation();

        if ($translation === null || $entry->isTranslatedIntoEveryLanguage() || ! $entry->user->canUseClaude()) {
            return;
        }

        TranslateEntryJob::dispatch($entry, $translation->getAttribute('locale'), EntryText::fromEntry($entry));
    }
}
