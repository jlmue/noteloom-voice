<?php

use App\Enums\RoleEnum;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Hash;

it('seeds the demo account as the superadmin with its notes and tasks', function () {
    $this->seed(DatabaseSeeder::class);

    $demoUser = UserSeeder::fetchDemoUser();

    expect($demoUser->email)->toBe('demo@noteloom.test')
        ->and(Hash::check('password', $demoUser->password))->toBeTrue()
        ->and($demoUser->hasVerifiedEmail())->toBeTrue()
        ->and($demoUser->assigned_role)->toBe(RoleEnum::Superadmin)
        ->and($demoUser->notes()->count())->toBe(3)
        ->and($demoUser->tasks()->count())->toBe(6)
        ->and($demoUser->notes()->first()->title)->toBe('Ideas for the spring newsletter');
});

it('seeds one demo account per role, each with its own titled tasks', function () {
    $this->seed(DatabaseSeeder::class);

    $manager = UserSeeder::fetchUser(UserSeeder::MANAGER_EMAIL);
    $teamMember = UserSeeder::fetchUser(UserSeeder::TEAM_MEMBER_EMAIL);

    expect(User::query()->count())->toBe(3)
        ->and($manager->assigned_role)->toBe(RoleEnum::Manager)
        ->and($teamMember->assigned_role)->toBe(RoleEnum::BusinessUser)
        ->and(Hash::check('password', $teamMember->password))->toBeTrue()
        ->and($manager->tasks()->count())->toBe(4)
        ->and($teamMember->tasks()->count())->toBe(3)
        ->and($teamMember->tasks()->first()->title)->toBe('Fix the contact form on the shop');
});

it('refuses to seed the demo accounts in production', function () {
    app()->detectEnvironment(fn (): string => 'production');

    expect(fn () => $this->artisan('db:seed', ['--force' => true]))->toThrow(LogicException::class);
    expect(User::query()->count())->toBe(0);
});
