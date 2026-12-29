<?php

namespace App\Actions\Profile;

use App\Models\User;

final readonly class RemoveClaudeApiKeyAction
{
    public function removeClaudeApiKey(User $user): User
    {
        $user->update(['claude_api_key' => null]);

        return $user;
    }
}
