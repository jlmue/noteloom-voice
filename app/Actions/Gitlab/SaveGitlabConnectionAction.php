<?php

namespace App\Actions\Gitlab;

use App\Data\GitlabConnectionData;
use App\Models\GitlabConnection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class SaveGitlabConnectionAction
{
    public function __construct(private ForgetGitlabIdsAction $forgetGitlabIds) {}

    /**
     * Saves the user's GitLab connection and forgets the stored issue IDs when it points at another project.
     */
    public function saveConnection(User $user, GitlabConnectionData $data): GitlabConnection
    {
        return DB::transaction(function () use ($user, $data): GitlabConnection {
            $connection = $user->gitlabConnection()->firstOrNew();
            $movesToAnotherProject = $connection->exists && ! $connection->pointsAt($data->baseUrl, $data->project);

            $connection->fill([
                'base_url' => $data->baseUrl,
                'project' => $data->project,
                'token' => $data->token ?? $connection->token,
                'is_enabled' => $data->isEnabled,
                'last_error' => null,
            ])->save();

            if ($movesToAnotherProject) {
                $this->forgetGitlabIds->forgetIdsOfUser($user);
            }

            return $connection;
        });
    }
}
