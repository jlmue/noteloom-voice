<?php

namespace App\Models\Concerns;

use App\Data\EntryFilters;
use App\Enums\SolutionStatusEnum;
use App\Models\Solution;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * What a note and a task have in common: an owner, solutions by Claude, and
 * the filters of their lists. See App\Contracts\EntryInterface.
 */
trait IsEntry
{
    /**
     * Set while the entry is saved: whether the save writes a new title or text in some language.
     */
    private bool $isSavingNewText = false;

    /**
     * Solutions point at a note or a task without a foreign key, so the
     * database cannot delete them along with their entry.
     */
    protected static function bootIsEntry(): void
    {
        static::deleting(function (self $entry): void {
            // An archived (soft-deleted) note or task keeps its solutions.
            if (! $entry->isForceDeleting()) {
                return;
            }

            $entry->solutions()->delete();
        });

        // The title and text live in the translations table, which the entry's own row does not see change.
        static::saving(function (self $entry): void {
            $entry->isSavingNewText = $entry->relationLoaded('translations')
                && $entry->translations->contains(fn (Model $translation): bool => $translation->isDirty());

            if ($entry->exists && $entry->isSavingNewText) {
                $entry->updateTimestamps();
            }
        });
    }

    /**
     * In the saving and saved events: whether this save changes anything, the entry's own row or its title and text.
     */
    public function isSavingChanges(): bool
    {
        return $this->isDirty() || $this->isSavingNewText;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphMany<Solution, $this>
     */
    public function solutions(): MorphMany
    {
        return $this->morphMany(Solution::class, 'solvable');
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function important(Builder $query): void
    {
        $query->where('is_important', true);
    }

    /**
     * Entries whose title or content contains the search term, in any language.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function matchingSearch(Builder $query, string $term): void
    {
        $query->whereHas('translations', function (Builder $query) use ($term): void {
            $query->whereLike('title', "%{$term}%")->orWhereLike('content', "%{$term}%");
        });
    }

    /**
     * Entries that lack the title and text in one of the app's languages.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function missingTranslation(Builder $query): void
    {
        $query->has('translations', '<', count(config()->array('translatable.locales')));
    }

    /**
     * Whether the entry has its title and text in every language of the app.
     */
    public function isTranslatedIntoEveryLanguage(): bool
    {
        return collect(config()->array('translatable.locales'))->every(fn (string $locale): bool => $this->hasTranslation($locale));
    }

    /**
     * Entries written on the given day. The day carries the user's time zone;
     * the database stores UTC.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function writtenOn(Builder $query, CarbonInterface $day): void
    {
        $day = CarbonImmutable::instance($day);

        // Stored times are in the application's time zone, the day is in the user's.
        $timezone = config()->string('app.timezone');

        $query->whereBetween('created_at', [
            $day->startOfDay()->setTimezone($timezone),
            $day->endOfDay()->setTimezone($timezone),
        ]);
    }

    /**
     * Entries for which Claude has found a solution.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withSolution(Builder $query): void
    {
        $query->whereHas('solutions', function (Builder $query): void {
            $query->where('status', SolutionStatusEnum::Found);
        });
    }

    /**
     * Narrows a list down to what the user filtered for.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function filteredBy(Builder $query, EntryFilters $filters): void
    {
        $query
            ->when($filters->hasSearch(), fn (Builder $query) => $query->matchingSearch((string) $filters->search))
            ->when($filters->importantOnly, fn (Builder $query) => $query->important())
            ->when($filters->writtenOn, fn (Builder $query, CarbonImmutable $day) => $query->writtenOn($day))
            ->when($filters->withSolutionOnly, fn (Builder $query) => $query->withSolution());
    }
}
