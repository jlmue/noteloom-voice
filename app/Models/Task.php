<?php

namespace App\Models;

use App\Contracts\EntryInterface;
use App\Enums\EntryKindEnum;
use App\Models\Concerns\IsEntry;
use App\Observers\TaskObserver;
use Astrotomic\Translatable\Translatable;
use Carbon\CarbonImmutable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Something to get done: it can have a due date, be started and be completed.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title in the current language, or the first language the task has
 * @property string $content in the current language, or the first language the task has
 * @property bool $is_important
 * @property CarbonImmutable|null $due_date
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $completed_at
 * @property int|null $gitlab_issue_iid
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read User $user
 * @property-read Collection<int, TaskTranslation> $translations
 */
#[Fillable(['is_important', 'due_date', 'started_at', 'completed_at'])]
#[ObservedBy(TaskObserver::class)]
class Task extends Model implements EntryInterface
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    use IsEntry;

    // Deleting a task is a soft delete: it moves to the archive. Only turning it into a note removes the row.
    use SoftDeletes;
    use Translatable;

    /**
     * Kept once per language, in task_translations.
     *
     * @var list<string>
     */
    public array $translatedAttributes = ['title', 'content'];

    /**
     * Every list and card shows the title, so it always comes along.
     *
     * @var list<string>
     */
    protected $with = ['translations'];

    public function kind(): EntryKindEnum
    {
        return EntryKindEnum::Task;
    }

    public function dueDate(): ?CarbonImmutable
    {
        return $this->due_date;
    }

    /**
     * The events that stand for this task in the calendars its owner connected.
     *
     * @return HasMany<CalendarEvent, $this>
     */
    public function calendarEvents(): HasMany
    {
        return $this->hasMany(CalendarEvent::class);
    }

    /**
     * Only a task with a due date has a day in a calendar.
     */
    public function isScheduled(): bool
    {
        return $this->due_date !== null;
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    /**
     * Tasks with a due date: what a calendar can show.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function scheduled(Builder $query): void
    {
        $query->whereNotNull('due_date');
    }

    /**
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('completed_at');
    }

    /**
     * Tasks the GitLab sync still has work for: no issue yet, or a found
     * solution or a chat message that is not a comment yet. Solutions and
     * replies that failed or are still searching never count.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function needingGitlabSync(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->whereNull('gitlab_issue_iid')->orWhereHas('solutions', function (Builder $query): void {
                $query->found()->where(function (Builder $query): void {
                    $query->whereNull('gitlab_note_id')->orWhereHas('messages', function (Builder $query): void {
                        $query->postable()->whereNull('gitlab_note_id');
                    });
                });
            });
        });
    }

    /**
     * Open tasks first, by importance and then the earliest due date; completed tasks after, the latest first.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function inListOrder(Builder $query): void
    {
        $query->orderByRaw('completed_at is not null')
            ->orderByDesc('completed_at')
            ->orderByDesc('is_important')
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->orderByDesc('id');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_important' => 'boolean',
            'due_date' => 'date',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
