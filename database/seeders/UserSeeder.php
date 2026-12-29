<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

class UserSeeder extends Seeder
{
    public const string DEMO_EMAIL = 'demo@noteloom.test';

    public const string MANAGER_EMAIL = 'manager@noteloom.test';

    public const string TEAM_MEMBER_EMAIL = 'team@noteloom.test';

    /**
     * Seed one demo account per role, each with the password "password"; never in production, where that password is public.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new LogicException('The demo accounts have a publicly known password and are not seeded in production.');
        }

        $this->createDemoUser(RoleEnum::Superadmin, 'John Doe', self::DEMO_EMAIL);
        $this->createDemoUser(RoleEnum::Manager, 'Jonas Hoffmann', self::MANAGER_EMAIL);
        $this->createDemoUser(RoleEnum::BusinessUser, 'Tom Becker', self::TEAM_MEMBER_EMAIL);
    }

    /**
     * The superadmin demo account that the other seeders fill with most entries.
     */
    public static function fetchDemoUser(): User
    {
        return self::fetchUser(self::DEMO_EMAIL);
    }

    /**
     * A demo account seeded by this class, by its email address.
     */
    public static function fetchUser(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function createDemoUser(RoleEnum $role, string $name, string $email): void
    {
        User::factory()->withRole($role)->create([
            'name' => $name,
            'email' => $email,
        ]);
    }
}
