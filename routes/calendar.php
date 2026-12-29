<?php

use App\Enums\CalendarProviderEnum;
use App\Http\Controllers\Calendar\CalendarAuthorizationController;
use App\Http\Controllers\Calendar\CalendarConnectionController;
use App\Http\Controllers\Calendar\CalendarConnectionTestController;
use App\Http\Controllers\Calendar\CalendarExportController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Calendar export and calendar sync
|--------------------------------------------------------------------------
|
| None of these addresses carries a locale. The callback above all: Google
| and Microsoft only return to an address that matches the registered
| redirect URI to the letter.
|
*/

Route::get('calendar/export', [CalendarExportController::class, 'show'])
    ->middleware(['auth', 'verified', 'throttle:notes'])
    ->name('calendar.export');

Route::middleware(['auth', 'verified', 'throttle:calendar-connections'])->group(function () {
    Route::put('settings/calendar-connections/{provider}', [CalendarConnectionController::class, 'update'])
        ->name('calendar-connections.update');
    Route::delete('settings/calendar-connections/{provider}', [CalendarConnectionController::class, 'destroy'])
        ->name('calendar-connections.destroy');
    Route::delete('settings/calendar-connections/{provider}/authorization', [CalendarAuthorizationController::class, 'destroy'])
        ->name('calendar-connections.disconnect');

    // Synology Calendar (CalDAV): "connect" is a test of the saved account.
    Route::post('settings/calendar-connections/{provider}/test', [CalendarConnectionTestController::class, 'store'])
        ->whereIn('provider', [CalendarProviderEnum::Synology->value])
        ->name('calendar-connections.test');

    // Google and Microsoft (OAuth 2): out to the consent page and back.
    Route::whereIn('provider', CalendarProviderEnum::oauthValues())->group(function () {
        Route::get('calendar-connections/{provider}/redirect', [CalendarAuthorizationController::class, 'redirect'])
            ->name('calendar-connections.redirect');
        Route::get('calendar-connections/{provider}/callback', [CalendarAuthorizationController::class, 'callback'])
            ->name('calendar-connections.callback');
    });
});
