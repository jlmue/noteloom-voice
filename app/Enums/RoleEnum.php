<?php

namespace App\Enums;

/**
 * The roles a user can hold. Every user holds exactly one.
 */
enum RoleEnum: string
{
    case Superadmin = 'superadmin';
    case Manager = 'manager';
    case BusinessUser = 'business_user';

    /**
     * The role a newly registered user starts with.
     */
    public static function default(): self
    {
        return self::BusinessUser;
    }

    /**
     * Every role as a choice of a select, named in the active locale.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $role): array => ['value' => $role->value, 'label' => $role->label()], self::cases());
    }

    /**
     * The permissions the role grants. A superadmin passes every check anyway, see AppServiceProvider.
     *
     * @return list<PermissionEnum>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Superadmin => PermissionEnum::cases(),
            self::Manager => [PermissionEnum::ViewTaskTimeline],
            self::BusinessUser => [],
        };
    }

    /**
     * The name of the role, in the active locale.
     */
    public function label(): string
    {
        return match ($this) {
            self::Superadmin => __('Superadmin'),
            self::Manager => __('Manager'),
            self::BusinessUser => __('Business user'),
        };
    }

    /**
     * One sentence on what the role is for, in the active locale.
     */
    public function description(): string
    {
        return match ($this) {
            self::Superadmin => __('May do anything, including managing users and their roles.'),
            self::Manager => __('Works with their own notes and tasks and keeps track of everyone’s due dates.'),
            self::BusinessUser => __('Works with their own notes and tasks.'),
        };
    }
}
