<?php

namespace App\Models;

use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use App\Models\Concerns\HasTranslatedContent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One message of the chat that follows a solution: a question of the user or
 * a reply by Claude.
 *
 * @property int $id
 * @property int $solution_id
 * @property SolutionMessageRoleEnum $role
 * @property SolutionStatusEnum $status
 * @property string|null $content
 * @property string|null $locale
 * @property array<string, string>|null $translations
 * @property list<array{title: string, url: string}>|null $sources
 * @property int|null $gitlab_note_id
 * @property CarbonImmutable|null $created_at
 * @property-read Solution $solution
 */
#[Fillable(['role', 'status', 'content', 'sources', 'locale', 'translations'])]
class SolutionMessage extends Model
{
    use HasTranslatedContent;

    /**
     * @return BelongsTo<Solution, $this>
     */
    public function solution(): BelongsTo
    {
        return $this->belongsTo(Solution::class);
    }

    /**
     * The user who owns the note or task the chat is about.
     */
    public function owner(): ?User
    {
        return $this->solution->owner();
    }

    /**
     * Narrows a query down to the messages that can become a GitLab comment:
     * every question of the user, and the replies Claude has finished. A
     * reply that failed or is still being written has no text to post.
     *
     * @param  Builder<SolutionMessage>  $query
     */
    #[Scope]
    protected function postable(Builder $query): void
    {
        $query->whereNotNull('content')->where(function (Builder $query): void {
            $query->where('role', SolutionMessageRoleEnum::User)->orWhere('status', SolutionStatusEnum::Found);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => SolutionMessageRoleEnum::class,
            'status' => SolutionStatusEnum::class,
            'sources' => 'array',
            'translations' => 'array',
        ];
    }
}
