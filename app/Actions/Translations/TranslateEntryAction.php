<?php

namespace App\Actions\Translations;

use App\Contracts\EntryInterface;
use App\Contracts\NoteInterpreterFactoryInterface;
use App\Data\EntryText;
use App\Exceptions\NoteInterpretationFailedException;
use Illuminate\Database\Eloquent\Model;

final readonly class TranslateEntryAction
{
    public function __construct(private NoteInterpreterFactoryInterface $interpreterFactory) {}

    /**
     * Saves the entry in every language Claude wrote from $source, the text it had in $locale.
     * $source itself is kept word for word under the language it is written in,
     * which need not be $locale: a Russian text typed on the German page.
     *
     * @throws NoteInterpretationFailedException
     */
    public function translateEntry(EntryInterface&Model $entry, string $locale, EntryText $source): void
    {
        $translation = $this->interpreterFactory->makeInterpreterFor($entry->user)->translateText($source);

        if ($translation === null || $this->wasEditedSince($entry, $locale, $source)) {
            return;
        }

        $texts = [...$translation->texts, $translation->writtenLocale => $source];
        $entry->fill(array_map(fn (EntryText $text): array => $text->toAttributes(), $texts))->save();
    }

    /**
     * An edit while Claude was writing wins: its own translation is on the way.
     */
    private function wasEditedSince(EntryInterface&Model $entry, string $locale, EntryText $source): bool
    {
        $entry->load('translations');
        $translation = $entry->translate($locale);

        return $translation === null || ! $source->equals(new EntryText($translation->getAttribute('title'), $translation->getAttribute('content')));
    }
}
