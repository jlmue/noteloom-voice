<?php

use App\Enums\PermissionEnum;
use App\Http\Controllers\Notes\NoteController;
use App\Http\Controllers\Settings\ArchiveController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\UserController;
use App\Http\Controllers\Tasks\CalendarController;
use App\Http\Controllers\Tasks\TaskController;
use App\Http\Controllers\Tasks\TimelineController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\ConfirmablePasswordController;
use Laravel\Fortify\Http\Controllers\EmailVerificationPromptController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;

/*
|--------------------------------------------------------------------------
| Pages
|--------------------------------------------------------------------------
|
| Every page a person can open. routes/web.php loads this file under the
| "{locale}" prefix, so each page exists once per language: /en/notes and
| /de/notes. Form posts and other actions carry no prefix and live in
| routes/web.php and routes/settings.php.
|
*/

Route::get('/', fn () => to_route('notes.index'))->name('home');

// The sign-in pages of Fortify. Its own page routes are switched off in
// config/fortify.php ("views"), because they cannot carry the locale prefix.
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::get('two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'create'])->name('two-factor.login');
});

Route::middleware('auth')->group(function () {
    Route::get('email/verify', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('user/confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');

    Route::get('settings', fn () => to_route('profile.edit'));
    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('notes', [NoteController::class, 'index'])->middleware('throttle:notes')->name('notes.index');
    Route::get('tasks', [TaskController::class, 'index'])->middleware('throttle:notes')->name('tasks.index');
    Route::get('calendar', [CalendarController::class, 'index'])->middleware('throttle:notes')->name('calendar.index');
    Route::get('timeline', [TimelineController::class, 'index'])
        ->middleware(['throttle:notes', 'can:'.PermissionEnum::ViewTaskTimeline->value])
        ->name('timeline.index');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');
    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
    Route::get('settings/archive', [ArchiveController::class, 'index'])->name('archive.index');
    Route::get('settings/users', [UserController::class, 'index'])->middleware('can:'.PermissionEnum::ManageUsers->value)->name('users.index');
    Route::get('settings/roles', [RoleController::class, 'index'])->middleware('can:'.PermissionEnum::ViewRoles->value)->name('roles.index');
});
