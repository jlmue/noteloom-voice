<?php

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('grants each role exactly its permissions', function (RoleEnum $role, array $granted) {
    $user = User::factory()->withRole($role)->create();

    foreach (PermissionEnum::cases() as $permission) {
        expect(Gate::forUser($user)->allows($permission->value))
            ->toBe(in_array($permission, $granted, true), "{$role->value} / {$permission->value}");
    }
})->with([
    'superadmin' => [RoleEnum::Superadmin, PermissionEnum::cases()],
    'manager' => [RoleEnum::Manager, [PermissionEnum::ViewTaskTimeline]],
    'business user' => [RoleEnum::BusinessUser, []],
]);

it('lets a superadmin pass every check, even on what belongs to someone else', function () {
    $superadmin = User::factory()->withRole(RoleEnum::Superadmin)->create();
    $task = Task::factory()->create();

    expect(Gate::forUser($superadmin)->allows('update', $task))->toBeTrue()
        ->and(Gate::forUser($superadmin)->allows('an-ability-nobody-defined'))->toBeTrue();
});

it('keeps the policies for everyone else', function (RoleEnum $role) {
    $user = User::factory()->withRole($role)->create();

    expect(Gate::forUser($user)->allows('update', Task::factory()->create()))->toBeFalse();
})->with([RoleEnum::Manager, RoleEnum::BusinessUser]);

it('tells whether a user is the superadmin', function (RoleEnum $role, bool $isSuperadmin) {
    $user = User::factory()->withRole($role)->create();

    expect($user->is_superadmin)->toBe($isSuperadmin)
        ->and($user->assigned_role)->toBe($role);
})->with([
    [RoleEnum::Superadmin, true],
    [RoleEnum::Manager, false],
    [RoleEnum::BusinessUser, false],
]);

it('still finds users by role through the scope of spatie', function () {
    $manager = User::factory()->withRole(RoleEnum::Manager)->create();
    User::factory()->withRole(RoleEnum::BusinessUser)->create();

    expect(User::role(RoleEnum::Manager)->pluck('id')->all())->toBe([$manager->id]);
});

it('knows no role and no superadmin for an account without a role', function () {
    $user = User::factory()->create();

    expect($user->assigned_role)->toBeNull()
        ->and($user->is_superadmin)->toBeFalse();
});

it('makes a newly registered user a business user', function () {
    $this->post(route('register.store'), [
        'name' => 'New Person',
        'email' => 'new@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(User::query()->where('email', 'new@example.com')->sole()->assigned_role)->toBe(RoleEnum::BusinessUser);
});

it('shares with the navigation what the user may open', function (RoleEnum $role, array $can) {
    $this->actingAs(User::factory()->withRole($role)->create())
        ->get(route('notes.index'))
        ->assertInertia(fn ($page) => $page->where('auth.can', $can));
})->with([
    'superadmin' => [RoleEnum::Superadmin, ['viewTaskTimeline' => true, 'manageUsers' => true, 'viewRoles' => true]],
    'manager' => [RoleEnum::Manager, ['viewTaskTimeline' => true, 'manageUsers' => false, 'viewRoles' => false]],
    'business user' => [RoleEnum::BusinessUser, ['viewTaskTimeline' => false, 'manageUsers' => false, 'viewRoles' => false]],
]);

it('gives a user a role from the console', function () {
    $user = User::factory()->withRole(RoleEnum::BusinessUser)->create(['email' => 'owner@example.com']);

    $this->artisan('users:assign-role', ['email' => 'owner@example.com', 'role' => 'superadmin'])->assertSuccessful();

    expect($user->fresh()->assigned_role)->toBe(RoleEnum::Superadmin);
});

it('refuses an unknown user or role in the console', function (string $email, string $role, string $error) {
    User::factory()->create(['email' => 'owner@example.com']);

    $this->artisan('users:assign-role', ['email' => $email, 'role' => $role])
        ->expectsOutput($error)
        ->assertFailed();
})->with([
    'unknown email' => ['nobody@example.com', 'superadmin', 'There is no user with this email address.'],
    'unknown role' => ['owner@example.com', 'king', 'There is no such role.'],
]);
