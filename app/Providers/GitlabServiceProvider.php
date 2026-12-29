<?php

namespace App\Providers;

use App\Contracts\GitlabClientInterface;
use App\Services\Gitlab\GitlabClient;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the GitLab sync. GitLab stays behind GitlabClientInterface.
 */
class GitlabServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(GitlabClientInterface::class, GitlabClient::class);
    }
}
