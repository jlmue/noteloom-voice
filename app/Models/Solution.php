<?php

namespace App\Models;

use App\Contracts\EntryInterface;
use App\Enums\SolutionStatusEnum;
use App\Models\Concerns\HasTranslatedContent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A solution Claude researched on the web for a note or task.
 *
 * @property int $id
 * @property string $solvable_type
 * @property int $solvable_id
 * @property SolutionStatusEnum $status
 * @property string|null $content
 * @property string|null $locale
 * @property array<string, string>|null $translations
 * @property list<array{title: string, url: string}>|null $sources
 * @property int|null $gitlab_note_id
 * @property CarbonImmutable|null $created_at
 * @property-read EntryInterface&Model $solvable
 * @property-read Collection<int, SolutionMessage> $messages
 */
#[Fillable(['status', 'content', 'sources', 'locale', 'translations'])]
class Solution extends Model
{
    use HasTranslatedContent;

    /**
     * The note or task the solution is for.
     *
     * @return MorphTo<Model, $this>
     */
    public function solvable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The user who owns the note or task, also while it is archived.
     */
    public function owner(): ?User
    {
        return User::query()->whereKey($this->solvable()->withTrashed()->value('user_id'))->first();
    }

    /**
     * The chat that follows the solution, oldest message first.
     *
     * @return HasMany<SolutionMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(SolutionMessage::class)->oldest('id');
    }

    /**
     * Solutions Claude has finished: only these have a text.
     *
     * @param  Builder<Solution>  $query
     */
    #[Scope]
    protected function found(Builder $query): void
    {
        $query->where('status', SolutionStatusEnum::Found)->whereNotNull('content');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SolutionStatusEnum::class,
            'sources' => 'array',
            'translations' => 'array',
        ];
    }
}
