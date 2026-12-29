<?php

use App\Enums\PermissionEnum;
use App\Http\Controllers\Settings\AvatarController;
use App\Http\Controllers\Settings\ClaudeApiKeyController;
use App\Http\Controllers\Settings\DailySolutionLimitController;
use App\Http\Controllers\Settings\GitlabConnectionController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\UserRoleController;
use Illuminate\Support\Facades\Route;

// The settings pages themselves are in routes/pages.php.
Route::middleware(['auth'])->group(function () {
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::post('settings/avatar', [AvatarController::class, 'update'])->middleware('throttle:10,1')->name('avatar.update');
    Route::delete('settings/avatar', [AvatarController::class, 'destroy'])->name('avatar.destroy');

    Route::put('settings/claude-api-key', [ClaudeApiKeyController::class, 'update'])->middleware('throttle:6,1')->name('claude-api-key.update');
    Route::delete('settings/claude-api-key', [ClaudeApiKeyController::class, 'destroy'])->name('claude-api-key.destroy');
    Route::put('settings/daily-solution-limit', [DailySolutionLimitController::class, 'update'])->name('daily-solution-limit.update');

    Route::put('settings/gitlab', [GitlabConnectionController::class, 'update'])->middleware('throttle:6,1')->name('gitlab-connection.update');
    Route::delete('settings/gitlab', [GitlabConnectionController::class, 'destroy'])->name('gitlab-connection.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::put('settings/users/{user}/role', [UserRoleController::class, 'update'])
        ->middleware(['throttle:30,1', 'can:'.PermissionEnum::ManageUsers->value])
        ->name('users.role.update');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
