<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Calendar sync
    |--------------------------------------------------------------------------
    |
    | Tasks with a due date are written into the calendars a user connected in
    | the profile. There are no credentials here: every user saves their own
    | (an OAuth app for Google and Microsoft, an account for Synology).
    |
    */

    'timeout_seconds' => (int) env('CALENDAR_TIMEOUT_SECONDS', 15),

    'google' => [
        'authorize_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
        'token_url' => 'https://oauth2.googleapis.com/token',
        'scope' => 'https://www.googleapis.com/auth/calendar.events',
        // Without both, Google hands out no refresh token on a second consent.
        'authorize_parameters' => ['access_type' => 'offline', 'prompt' => 'consent'],
        'events_url' => 'https://www.googleapis.com/calendar/v3/calendars/primary/events',
    ],

    // "{tenant}" is replaced by the tenant saved with the connection.
    'outlook' => [
        'authorize_url' => 'https://login.microsoftonline.com/{tenant}/oauth2/v2.0/authorize',
        'token_url' => 'https://login.microsoftonline.com/{tenant}/oauth2/v2.0/token',
        'scope' => 'offline_access Calendars.ReadWrite',
        'authorize_parameters' => ['response_mode' => 'query'],
        'events_url' => 'https://graph.microsoft.com/v1.0/me/events',
        'default_tenant' => 'common',
    ],

];
