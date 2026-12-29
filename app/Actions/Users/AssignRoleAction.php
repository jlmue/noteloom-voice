<?php

namespace App\Actions\Users;

use App\Enums\RoleEnum;
use App\Models\User;

final readonly class AssignRoleAction
{
    /**
     * Gives the user this role in place of the one they held.
     */
    public function assignRole(User $user, RoleEnum $role): void
    {
        $user->syncRoles([$role]);
    }
}
