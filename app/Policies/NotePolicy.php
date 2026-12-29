<?php

namespace App\Policies;

use App\Models\Note;
use App\Models\User;

class NotePolicy
{
    /**
     * Also covers what belongs to the note: its solutions, and making it a task.
     */
    public function update(User $user, Note $note): bool
    {
        return $this->ownsNote($user, $note);
    }

    public function delete(User $user, Note $note): bool
    {
        return $this->ownsNote($user, $note);
    }

    /**
     * Only what is in the archive can come back from it.
     */
    public function restore(User $user, Note $note): bool
    {
        return $this->ownsNote($user, $note) && $note->trashed();
    }

    private function ownsNote(User $user, Note $note): bool
    {
        return $note->user_id === $user->id;
    }
}
