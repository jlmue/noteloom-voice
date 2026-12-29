<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Users\AssignRoleAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UserRoleUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserRoleController extends Controller
{
    public function update(UserRoleUpdateRequest $request, User $user, AssignRoleAction $assignRole): RedirectResponse
    {
        $assignRole->assignRole($user, $request->role());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Role saved.')]);

        return back();
    }
}
