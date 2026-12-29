<?php

namespace App\Actions\Profile;

use App\Models\User;
use Illuminate\Http\UploadedFile;

final readonly class UpdateAvatarAction
{
    public function __construct(private RemoveAvatarAction $removeAvatar) {}

    /**
     * Store the new profile picture and delete the one it replaces.
     */
    public function updateAvatar(User $user, UploadedFile $picture): User
    {
        $path = $picture->store('avatars', 'public');

        if ($path === false) {
            return $user;
        }

        $this->removeAvatar->removeAvatar($user);
        $user->update(['avatar_path' => $path]);

        return $user;
    }
}
