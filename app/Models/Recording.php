<?php

namespace App\Models;

use App\Contracts\EntryInterface;
use App\Enums\EntryKindEnum;
use App\Enums\RecordingFailureEnum;
use App\Enums\RecordingStatusEnum;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Storage;

/**
 * A voice recording on its way through the queue to becoming a note or a task.
 *
 * @property int $id
 * @property int $user_id
 * @property string|null $entry_type
 * @property int|null $entry_id
 * @property string $path
 * @property CarbonImmutable $recorded_on
 * @property string $locale
 * @property RecordingStatusEnum $status
 * @property RecordingFailureEnum|null $failure
 * @property EntryKindEnum|null $expected_kind
 * @property bool $was_written_by_ai
 * @property-read User $user
 * @property-read (EntryInterface&Model)|null $entry
 */
#[Fillable(['path', 'recorded_on', 'locale', 'status', 'failure', 'expected_kind', 'was_written_by_ai'])]
class Recording extends Model
{
    use Prunable;

    /**
     * A recording only matters until the browser has fetched its result, so
     * the daily `model:prune` removes those older than a day.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDay());
    }

    /**
     * A recording that never got processed still has its audio file.
     */
    protected function pruning(): void
    {
        Storage::disk('local')->delete($this->path);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The note or task the recording became. Null until it is processed, and
     * again once that entry is deleted.
     *
     * @return MorphTo<Model, $this>
     */
    public function entry(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recorded_on' => 'immutable_date',
            'locale' => 'string',
            'status' => RecordingStatusEnum::class,
            'failure' => RecordingFailureEnum::class,
            'expected_kind' => EntryKindEnum::class,
            'was_written_by_ai' => 'boolean',
        ];
    }
}
