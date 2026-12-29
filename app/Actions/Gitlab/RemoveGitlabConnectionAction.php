<?php

namespace App\Actions\Gitlab;

use App\Models\User;

final readonly class RemoveGitlabConnectionAction
{
    /**
     * Removes the address, the project and the token. The issue and comment
     * IDs stay with the tasks: when the same project is added again, the
     * sync goes on where it stopped. Nothing changes in GitLab.
     */
    public function removeConnection(User $user): void
    {
        $user->gitlabConnection()->delete();
    }
}
