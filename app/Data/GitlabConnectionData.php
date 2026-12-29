<?php

namespace App\Data;

/**
 * What the profile form sends for the GitLab connection.
 */
final readonly class GitlabConnectionData
{
    /**
     * @param  string|null  $token  null keeps the token that is already saved
     */
    public function __construct(
        public string $baseUrl,
        public string $project,
        public ?string $token,
        public bool $isEnabled,
    ) {}
}
