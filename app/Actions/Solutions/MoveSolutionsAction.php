<?php

namespace App\Actions\Solutions;

use App\Contracts\EntryInterface;

final readonly class MoveSolutionsAction
{
    /**
     * Hand the solutions of one entry to another, with their chats: used when
     * a note becomes a task or a task becomes a note.
     */
    public function moveSolutions(EntryInterface $from, EntryInterface $to): void
    {
        $from->solutions()->update([
            'solvable_type' => $to->kind()->value,
            'solvable_id' => $to->id,
        ]);
    }
}
