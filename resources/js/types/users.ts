import type { Task } from './notes';

/** A value of app/Enums/RoleEnum.php. */
export type Role = 'superadmin' | 'manager' | 'business_user';

/** One choice of the role select, named in the active locale. */
export interface RoleOption {
    value: Role;
    label: string;
}

/** A user in the user list of the settings, see app/Http/Resources/UserResource.php. */
export interface ManagedUser {
    id: number;
    name: string;
    email: string;
    avatar: string | null;
    /** Null for an account that has no role yet. */
    role: Role | null;
}

/** A role with what it may do, see app/Http/Resources/RoleResource.php. */
export interface RoleSummary {
    name: Role;
    name_label: string;
    description: string;
    users_count: number;
    permissions: { name: string; name_label: string }[];
}

/** A lane of the timeline, see app/Http/Resources/TimelineUserResource.php. */
export interface TimelineUser {
    id: number;
    name: string;
    avatar: string | null;
    /** The user's tasks due in the weeks on screen, the earliest first. */
    tasks: Task[];
}

/** Someone the timeline can be narrowed to. */
export type TimelinePerson = Omit<TimelineUser, 'tasks'>;

/** How the timeline is narrowed down, see app/Data/TimelineFilters.php. */
export interface TimelineFilters {
    /** The users whose lanes are shown; empty shows everyone. */
    users: number[];
    important: boolean;
    /** Only tasks not yet done. */
    open: boolean;
}
