<?php

namespace App\Contracts;

use App\Enums\EntryKindEnum;
use App\Models\Solution;
use App\Models\User;
use Astrotomic\Translatable\Contracts\Translatable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * A note or a task: code that works with either one asks for this, never for a model.
 *
 * @phpstan-require-extends Model
 *
 * @property-read int $id
 * @property-read int $user_id
 * @property-read string $title in the current language, or the first language the entry has
 * @property-read string $content in the current language, or the first language the entry has
 * @property-read bool $is_important
 * @property-read CarbonImmutable|null $created_at
 * @property-read User $user
 */
interface EntryInterface extends Translatable
{
    public const int TITLE_MAX_LENGTH = 120;

    public const int CONTENT_MAX_LENGTH = 5000;

    public function kind(): EntryKindEnum;

    /**
     * The day the entry is due. Only a task can have one.
     */
    public function dueDate(): ?CarbonImmutable;

    /**
     * Whether the entry has its title and text in every language of the app.
     */
    public function isTranslatedIntoEveryLanguage(): bool;

    /**
     * @return MorphMany<Solution, *>
     */
    public function solutions(): MorphMany;
}
