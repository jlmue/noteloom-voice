<?php

namespace App\Actions\Notes;

use App\Data\EntryFilters;
use App\Models\Note;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;

final readonly class ListNotesAction
{
    private const int NOTES_PER_PAGE = 20;

    /**
     * One page of the user's notes that pass the filters, newest first.
     *
     * @return Paginator<int, Note>
     */
    public function listNotes(User $user, EntryFilters $filters): Paginator
    {
        return $user->notes()
            ->filteredBy($filters)
            ->latest()
            ->latest('id')
            ->simplePaginate(self::NOTES_PER_PAGE);
    }

    public function countNotes(User $user): int
    {
        return $user->notes()->count();
    }
}
