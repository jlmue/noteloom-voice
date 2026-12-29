<?php

namespace App\Actions\Users;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

final readonly class SyncRolesAction
{
    /**
     * Writes the roles and permissions of RoleEnum and PermissionEnum to the database; safe to run again.
     */
    public function syncRoles(): void
    {
        foreach (PermissionEnum::cases() as $permission) {
            Permission::findOrCreate($permission->value);
        }

        foreach (RoleEnum::cases() as $role) {
            Role::findOrCreate($role->value)->syncPermissions(
                array_map(fn (PermissionEnum $permission): string => $permission->value, $role->permissions()),
            );
        }
    }
}
