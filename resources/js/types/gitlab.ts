/** Why the last GitLab sync run failed, see app/Enums/GitlabErrorEnum.php. */
export type GitlabError =
    | 'unauthorized'
    | 'forbidden'
    | 'not_found'
    | 'rate_limited'
    | 'server_error'
    | 'unreachable'
    | 'failed';

/**
 * The user's GitLab connection, see GitlabConnectionResource; the token never reaches the browser.
 */
export interface GitlabConnection {
    base_url: string;
    project: string;
    has_token: boolean;
    is_enabled: boolean;
    /** When a task was last synced, as an ISO moment; null before the first sync. */
    last_synced_at: string | null;
    last_error: GitlabError | null;
    /** What to tell the user about last_error, in the active locale. */
    last_error_label: string | null;
}
