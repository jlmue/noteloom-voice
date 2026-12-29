export type User = {
    id: number;
    name: string;
    email: string;
    /** URL of the profile picture, null without one. */
    avatar: string | null;
    /** Whether the user saved a Claude API key. The key itself never reaches the browser. */
    has_claude_api_key: boolean;
    /** How many solution searches the daily run may start for the user; 0 is off. */
    daily_solution_limit: number;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

/** What the navigation offers the signed-in user; the server checks again on every request. */
export type Abilities = {
    viewTaskTimeline: boolean;
    manageUsers: boolean;
    viewRoles: boolean;
};

export type Auth = {
    user: User;
    can: Abilities;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
