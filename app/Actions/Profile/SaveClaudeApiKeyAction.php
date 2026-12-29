<?php

namespace App\Actions\Profile;

use App\Models\User;

final readonly class SaveClaudeApiKeyAction
{
    /**
     * The model encrypts the key before it reaches the database.
     */
    public function saveClaudeApiKey(User $user, string $apiKey): User
    {
        $user->update(['claude_api_key' => $apiKey]);

        return $user;
    }
}
