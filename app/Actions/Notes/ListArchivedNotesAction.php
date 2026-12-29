<?php

namespace App\Actions\Notes;

use App\Models\Note;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;

final readonly class ListArchivedNotesAction
{
    private const int NOTES_PER_PAGE = 30;

    /**
     * One page of the user's archived notes, the one archived last first.
     *
     * @return Paginator<int, Note>
     */
    public function listArchivedNotes(User $user): Paginator
    {
        return $user->notes()
            ->onlyTrashed()
            ->latest('deleted_at')
            ->latest('id')
            ->simplePaginate(self::NOTES_PER_PAGE);
    }

    public function countArchivedNotes(User $user): int
    {
        return $user->notes()->onlyTrashed()->count();
    }
}
