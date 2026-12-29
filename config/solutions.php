<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daily Search
    |--------------------------------------------------------------------------
    |
    | Once a day the scheduler queues a web search by Claude for every note
    | and open task that has no solution yet. Each search is a paid request
    | with the API key of the entry's owner. How many searches a day are
    | allowed is set by each user in their profile. Set "enabled" to false to
    | turn the daily run off for everyone.
    |
    */

    'daily' => [
        'enabled' => (bool) env('SOLUTIONS_DAILY_ENABLED', true),
        'time' => env('SOLUTIONS_DAILY_TIME', '06:00'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Requests Per Day
    |--------------------------------------------------------------------------
    |
    | How many searches and follow-up questions one user may start by hand in
    | a day. Each holds a queue worker for minutes, so this keeps one account
    | from filling the queue. The daily run above does not count.
    |
    */

    'requests_per_day' => (int) env('SOLUTIONS_REQUESTS_PER_DAY', 50),

];
