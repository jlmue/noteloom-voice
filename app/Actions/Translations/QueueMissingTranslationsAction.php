<?php

namespace App\Actions\Translations;

use App\Contracts\EntryInterface;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

final readonly class QueueMissingTranslationsAction
{
    public function __construct(private QueueEntryTranslationAction $queueTranslation) {}

    /**
     * Lets Claude write the missing languages of every entry, archived ones
     * included. Each translation is billed to the owner's own key.
     *
     * @return int how many translations were queued
     */
    public function queueMissingTranslations(): int
    {
        $queued = 0;

        User::query()->whereNotNull('claude_api_key')->each(function (User $user) use (&$queued): void {
            $queued += $this->queueFor($user->notes()->withTrashed()->missingTranslation()->get());
            $queued += $this->queueFor($user->tasks()->withTrashed()->missingTranslation()->get());
        });

        return $queued;
    }

    /**
     * @param  Collection<int, covariant EntryInterface&Model>  $entries
     */
    private function queueFor(Collection $entries): int
    {
        $entries->each(fn (EntryInterface&Model $entry) => $this->queueTranslation->queueTranslation($entry));

        return $entries->count();
    }
}
