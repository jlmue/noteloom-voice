<?php

use App\Enums\RoleEnum;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

it('sends guests to the login page', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with(['users.index', 'roles.index']);

it('keeps the user and role lists from everyone but the superadmin', function (RoleEnum $role, string $route) {
    $this->actingAs(User::factory()->withRole($role)->create())
        ->get(route($route))
        ->assertForbidden();
})->with([RoleEnum::Manager, RoleEnum::BusinessUser])->with(['users.index', 'roles.index']);

it('lists every user with their role, by name', function () {
    $superadmin = User::factory()->withRole(RoleEnum::Superadmin)->create(['name' => 'Ada Admin']);
    User::factory()->withRole(RoleEnum::Manager)->create(['name' => 'Mia Manager']);
    User::factory()->withRole(RoleEnum::BusinessUser)->create(['name' => 'Ben Business']);

    $this->actingAs($superadmin)->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Users')
            ->has('users.data', 3)
            ->where('users.data.0.name', 'Ada Admin')
            ->where('users.data.0.role', 'superadmin')
            ->where('users.data.1.name', 'Ben Business')
            ->where('users.data.1.role', 'business_user')
            ->where('users.data.2.role', 'manager')
            ->missing('users.data.0.claude_api_key')
            ->has('roles', 3));
});

it('lets the superadmin give a user another role', function () {
    $user = User::factory()->withRole(RoleEnum::BusinessUser)->create();

    $this->actingAs(User::factory()->withRole(RoleEnum::Superadmin)->create())
        ->from(route('users.index'))
        ->put(route('users.role.update', $user), ['role' => 'manager'])
        ->assertRedirect(route('users.index'))
        ->assertInertiaFlash('toast.message', 'Role saved.');

    expect($user->fresh()->assigned_role)->toBe(RoleEnum::Manager)
        ->and($user->fresh()->roles)->toHaveCount(1);
});

it('lets nobody else change a role', function (RoleEnum $role) {
    $user = User::factory()->withRole(RoleEnum::BusinessUser)->create();

    $this->actingAs(User::factory()->withRole($role)->create())
        ->put(route('users.role.update', $user), ['role' => 'superadmin'])
        ->assertForbidden();

    expect($user->fresh()->assigned_role)->toBe(RoleEnum::BusinessUser);
})->with([RoleEnum::Manager, RoleEnum::BusinessUser]);

it('keeps the superadmin from changing their own role', function () {
    $superadmin = User::factory()->withRole(RoleEnum::Superadmin)->create();

    $this->actingAs($superadmin)
        ->put(route('users.role.update', $superadmin), ['role' => 'business_user'])
        ->assertForbidden();

    expect($superadmin->fresh()->assigned_role)->toBe(RoleEnum::Superadmin);
});

it('accepts only a role the app knows', function (mixed $role) {
    $user = User::factory()->withRole(RoleEnum::BusinessUser)->create();

    $this->actingAs(User::factory()->withRole(RoleEnum::Superadmin)->create())
        ->put(route('users.role.update', $user), ['role' => $role])
        ->assertSessionHasErrors('role');

    expect($user->fresh()->assigned_role)->toBe(RoleEnum::BusinessUser);
})->with(['king', '', null]);

it('lists the roles with their permissions in the language of the page', function () {
    $this->actingAs(User::factory()->withRole(RoleEnum::Superadmin)->create())
        ->get(route('roles.index', ['locale' => 'de']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Roles')
            ->has('roles', 3)
            ->where('roles.0.name', 'superadmin')
            ->where('roles.0.users_count', 1)
            ->has('roles.0.permissions', 3)
            ->where('roles.1.name', 'manager')
            ->where('roles.1.name_label', 'Manager')
            ->where('roles.1.permissions', [[
                'name' => 'view_task_timeline',
                'name_label' => 'Die Zeitachse der Aufgaben aller Nutzer sehen',
            ]])
            ->where('roles.2.name_label', 'Business-Nutzer')
            ->where('roles.2.permissions', []));
});
