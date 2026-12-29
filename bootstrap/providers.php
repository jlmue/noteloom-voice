<?php

use App\Providers\AppServiceProvider;
use App\Providers\CalendarServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\GitlabServiceProvider;
use App\Providers\VoiceServiceProvider;

return [
    AppServiceProvider::class,
    CalendarServiceProvider::class,
    FortifyServiceProvider::class,
    GitlabServiceProvider::class,
    VoiceServiceProvider::class,
];
