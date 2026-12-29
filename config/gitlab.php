<?php

return [

    /*
    |--------------------------------------------------------------------------
    | GitLab sync
    |--------------------------------------------------------------------------
    |
    | A scheduled command writes one task a minute as an issue into the GitLab
    | project a user set in the profile. There are no credentials here: every
    | user saves their own address, project and access token.
    |
    */

    'timeout_seconds' => (int) env('GITLAB_TIMEOUT_SECONDS', 15),

];
