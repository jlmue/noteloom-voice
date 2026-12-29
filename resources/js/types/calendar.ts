export type CalendarProvider = 'google' | 'outlook' | 'synology';

/** Why a calendar connection stopped working, see app/Enums/CalendarErrorEnum.php. */
export type CalendarError =
    | 'access_revoked'
    | 'credentials_rejected'
    | 'unreachable'
    | 'sync_failed';

/**
 * One calendar connection, see CalendarConnectionResource; the credentials never reach the browser.
 */
export interface CalendarConnection {
    provider: CalendarProvider;
    has_credentials: boolean;
    is_connected: boolean;
    connected_at: string | null;
    last_error: CalendarError | null;
    /** What to tell the user about last_error, in the active locale. */
    last_error_label: string | null;
    /** The address to register in the OAuth app; null for Synology, which has no OAuth. */
    redirect_uri: string | null;
}

/** One input of a provider's credentials form. */
export interface CalendarCredentialField {
    name: string;
    label: string;
    type: 'text' | 'password' | 'url';
    placeholder?: string;
    maxlength: number;
    isOptional?: boolean;
}
