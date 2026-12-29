<?php

namespace Database\Factories;

use App\Enums\CalendarProviderEnum;
use App\Models\CalendarConnection;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarConnection>
 */
class CalendarConnectionFactory extends Factory
{
    /**
     * A Google connection whose credentials are saved, not yet connected.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'provider' => CalendarProviderEnum::Google,
            'client_id' => '1234567890-test.apps.googleusercontent.com',
            'client_secret' => 'test-google-client-secret',
        ];
    }

    public function outlook(): static
    {
        return $this->state(fn (array $attributes) => [
            'provider' => CalendarProviderEnum::Outlook,
            'client_id' => '11112222-3333-4444-5555-666677778888',
            'client_secret' => 'test-outlook-client-secret',
            'tenant' => 'common',
        ]);
    }

    public function synology(): static
    {
        return $this->state(fn (array $attributes) => [
            'provider' => CalendarProviderEnum::Synology,
            'client_id' => null,
            'client_secret' => null,
            'server_url' => 'https://nas.example.com:5001/caldav/demo/home/',
            'username' => 'demo',
            'password' => 'test-synology-password',
        ]);
    }

    public function connected(): static
    {
        return $this->state(fn (array $attributes) => [
            'refresh_token' => $attributes['provider'] === CalendarProviderEnum::Synology ? null : 'test-refresh-token',
            'connected_at' => now(),
        ]);
    }
}
