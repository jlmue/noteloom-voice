<?php

namespace App\Models;

use App\Contracts\EntryInterface;
use App\Enums\EntryKindEnum;
use App\Models\Concerns\IsEntry;
use Astrotomic\Translatable\Translatable;
use Carbon\CarbonImmutable;
use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Something the user wrote down. A note has no deadline and is never "done";
 * what needs doing is a Task.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title in the current language, or the first language the note has
 * @property string $content in the current language, or the first language the note has
 * @property bool $is_important
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read User $user
 * @property-read Collection<int, NoteTranslation> $translations
 */
#[Fillable(['is_important'])]
class Note extends Model implements EntryInterface
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    use IsEntry;

    // Deleting a note is a soft delete: it waits in the archive for a month, then a daily job removes the row.
    use SoftDeletes;
    use Translatable;

    /**
     * Kept once per language, in note_translations.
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
        return EntryKindEnum::Note;
    }

    public function dueDate(): ?CarbonImmutable
    {
        return null;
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
        ];
    }
}
