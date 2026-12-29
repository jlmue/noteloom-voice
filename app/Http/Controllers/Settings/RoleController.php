<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoleResource;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

/**
 * The roles, what each one may do and how many users hold it.
 */
class RoleController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('settings/Roles', [
            // Created in the order of RoleEnum, so the ID keeps that order.
            'roles' => RoleResource::collection(Role::query()->with('permissions')->withCount('users')->orderBy('id')->get())->resolve(),
        ]);
    }
}
