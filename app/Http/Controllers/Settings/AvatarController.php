<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Profile\RemoveAvatarAction;
use App\Actions\Profile\UpdateAvatarAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AvatarUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AvatarController extends Controller
{
    public function update(AvatarUpdateRequest $request, UpdateAvatarAction $updateAvatar): RedirectResponse
    {
        $updateAvatar->updateAvatar($request->user(), $request->picture());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile picture updated.')]);

        return back();
    }

    public function destroy(Request $request, RemoveAvatarAction $removeAvatar): RedirectResponse
    {
        $removeAvatar->removeAvatar($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile picture removed.')]);

        return back();
    }
}
