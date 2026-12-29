<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Users\ListUsersAction;
use App\Enums\RoleEnum;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Inertia\Inertia;
use Inertia\Response;

/**
 * All users and their roles, for the superadmin to assign.
 */
class UserController extends Controller
{
    public function index(ListUsersAction $listUsers): Response
    {
        return Inertia::render('settings/Users', [
            // Loaded page by page as the superadmin scrolls, see <InfiniteScroll> in the page.
            'users' => Inertia::scroll(fn () => UserResource::collection($listUsers->listUsers())),
            'roles' => RoleEnum::options(),
        ]);
    }
}
