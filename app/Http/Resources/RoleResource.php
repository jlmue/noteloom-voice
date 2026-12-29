<?php

namespace App\Http\Resources;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * A role with its permissions, named in the active locale, see resources/js/types/users.ts.
 *
 * @mixin Role
 */
class RoleResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = RoleEnum::from($this->name);

        return [
            'name' => $role->value,
            'name_label' => $role->label(),
            'description' => $role->description(),
            'users_count' => $this->users_count,
            'permissions' => $this->permissions->map(fn (Permission $permission): array => [
                'name' => $permission->name,
                'name_label' => PermissionEnum::from($permission->name)->label(),
            ])->all(),
        ];
    }
}
