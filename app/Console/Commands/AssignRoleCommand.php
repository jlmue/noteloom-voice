<?php

namespace App\Console\Commands;

use App\Actions\Users\AssignRoleAction;
use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('users:assign-role {email : The email address of the user} {role : superadmin, manager or business_user}')]
#[Description('Give a user a role, for example the first superadmin of a new installation')]
class AssignRoleCommand extends Command
{
    public function handle(AssignRoleAction $assignRole): int
    {
        $role = RoleEnum::tryFrom($this->argument('role'));
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($role === null || $user === null) {
            $this->error($role === null ? 'There is no such role.' : 'There is no user with this email address.');

            return self::FAILURE;
        }

        $assignRole->assignRole($user, $role);
        $this->info("{$user->email} is now {$role->value}.");

        return self::SUCCESS;
    }
}
