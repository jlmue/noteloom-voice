<?php

namespace App\Actions\Entries;

use App\Actions\Translations\QueueEntryTranslationAction;
use App\Contracts\EntryInterface;
use App\Data\EntryText;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final readonly class UpdateEntryAction
{
    public function __construct(private QueueEntryTranslationAction $queueTranslation) {}

    /**
     * Saves an edited note or task. A changed title or text makes the other
     * languages out of date: they are removed and Claude writes them anew.
     *
     * @param  array<string, EntryText>  $texts  the edited text keyed by locale
     * @param  array<string, mixed>  $attributes  everything else the user set
     */
    public function updateEntry(EntryInterface&Model $entry, array $texts, array $attributes): void
    {
        $isTextChanged = collect($texts)->contains(fn (EntryText $text): bool => ! $text->equals(EntryText::fromEntry($entry)));

        DB::transaction(function () use ($entry, $texts, $attributes, $isTextChanged): void {
            if ($isTextChanged) {
                $entry->deleteTranslations(array_values(array_diff(config()->array('translatable.locales'), array_keys($texts))));
                $entry->fill(array_map(fn (EntryText $text): array => $text->toAttributes(), $texts));
            }

            $entry->fill($attributes)->save();
        });

        if ($isTextChanged) {
            $this->queueTranslation->queueTranslation($entry);
        }
    }
}
