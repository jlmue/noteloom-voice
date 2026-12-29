<?php

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Spatie\Permission\Models\Role;

function rolesMigration(): object
{
    return require database_path('migrations/2026_12_22_110000_create_roles_and_permissions.php');
}

it('writes every role with the permissions it grants', function () {
    rolesMigration()->down();

    expect(Role::query()->count())->toBe(0);

    rolesMigration()->up();

    foreach (RoleEnum::cases() as $role) {
        $granted = Role::findByName($role->value)->permissions->pluck('name')->sort()->values()->all();
        $expected = collect($role->permissions())->map(fn (PermissionEnum $permission): string => $permission->value)->sort()->values()->all();

        expect($granted)->toBe($expected);
    }
});

it('can run again without changing the roles', function () {
    rolesMigration()->up();

    expect(Role::query()->count())->toBe(count(RoleEnum::cases()));
});
