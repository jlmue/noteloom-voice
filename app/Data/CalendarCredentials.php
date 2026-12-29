<?php

namespace App\Data;

/**
 * What a user saves in the profile to reach one calendar: an OAuth app for
 * Google and Microsoft, an account for Synology. The other half stays null.
 */
final readonly class CalendarCredentials
{
    public function __construct(
        public ?string $clientId = null,
        public ?string $clientSecret = null,
        public ?string $tenant = null,
        public ?string $serverUrl = null,
        public ?string $username = null,
        public ?string $password = null,
    ) {}

    /**
     * @return array{client_id: string|null, client_secret: string|null, tenant: string|null, server_url: string|null, username: string|null, password: string|null}
     */
    public function toAttributes(): array
    {
        return [
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
            'tenant' => $this->tenant,
            'server_url' => $this->serverUrl,
            'username' => $this->username,
            'password' => $this->password,
        ];
    }
}
