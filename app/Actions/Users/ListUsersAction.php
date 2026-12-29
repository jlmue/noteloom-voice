<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;

final readonly class ListUsersAction
{
    private const int USERS_PER_PAGE = 30;

    /**
     * One page of all users with their role, by name.
     *
     * @return Paginator<int, User>
     */
    public function listUsers(): Paginator
    {
        return User::query()
            ->with('roles')
            ->orderBy('name')
            ->orderBy('id')
            ->simplePaginate(self::USERS_PER_PAGE);
    }
}
