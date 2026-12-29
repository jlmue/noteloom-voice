<?php

namespace App\Enums;

/**
 * What a role may do beyond working with its own notes and tasks.
 */
enum PermissionEnum: string
{
    case ViewTaskTimeline = 'view_task_timeline';
    case ManageUsers = 'manage_users';
    case ViewRoles = 'view_roles';

    /**
     * What the roles page shows, in the active locale.
     */
    public function label(): string
    {
        return match ($this) {
            self::ViewTaskTimeline => __('See the timeline of all users’ tasks'),
            self::ManageUsers => __('Assign roles to users'),
            self::ViewRoles => __('See the roles and their permissions'),
        };
    }
}
