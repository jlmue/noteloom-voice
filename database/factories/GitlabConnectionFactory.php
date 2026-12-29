<?php

namespace Database\Factories;

use App\Models\GitlabConnection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GitlabConnection>
 */
class GitlabConnectionFactory extends Factory
{
    /**
     * A saved connection with the sync switched on.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'base_url' => 'https://gitlab.example.com',
            'project' => 'team/tasks',
            'token' => 'glpat-test-token-0123456789',
            'is_enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_enabled' => false,
        ]);
    }
}
