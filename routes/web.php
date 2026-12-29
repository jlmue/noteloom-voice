<?php

use App\Http\Controllers\LocaleRedirectController;
use App\Http\Controllers\Notes\NoteController;
use App\Http\Controllers\Notes\NoteRestorationController;
use App\Http\Controllers\Notes\NoteTaskController;
use App\Http\Controllers\Recordings\RecordingController;
use App\Http\Controllers\Solutions\SolutionController;
use App\Http\Controllers\Solutions\SolutionMessageController;
use App\Http\Controllers\Tasks\TaskCompletionController;
use App\Http\Controllers\Tasks\TaskController;
use App\Http\Controllers\Tasks\TaskNoteController;
use App\Http\Controllers\Tasks\TaskRestorationController;
use App\Http\Controllers\Tasks\TaskStageController;
use App\Support\LocaleUrl;
use Illuminate\Support\Facades\Route;

// Pages: each one carries its language as the first part of its address.
Route::prefix('{locale}')
    ->whereIn('locale', LocaleUrl::supportedLocales())
    ->group(__DIR__.'/pages.php');

// Actions: no prefix. They answer in the language of the page they came from.
Route::middleware(['auth', 'verified', 'throttle:notes'])->group(function () {
    Route::resource('notes', NoteController::class)->only(['store', 'update', 'destroy']);
    Route::resource('tasks', TaskController::class)->only(['store', 'update', 'destroy']);

    // A note becomes a task and a task a note: the one is created, the other is gone.
    Route::post('notes/{note}/task', [NoteTaskController::class, 'store'])->name('notes.task.store');
    Route::post('tasks/{task}/note', [TaskNoteController::class, 'store'])->name('tasks.note.store');

    // Out of the archive: the routes find archived (soft-deleted) entries too.
    Route::post('notes/{note}/restoration', [NoteRestorationController::class, 'store'])->withTrashed()->name('notes.restoration.store');
    Route::post('tasks/{task}/restoration', [TaskRestorationController::class, 'store'])->withTrashed()->name('tasks.restoration.store');

    Route::put('tasks/{task}/completion', [TaskCompletionController::class, 'store'])->name('tasks.completion.store');
    Route::delete('tasks/{task}/completion', [TaskCompletionController::class, 'destroy'])->name('tasks.completion.destroy');
    Route::put('tasks/{task}/stage', [TaskStageController::class, 'update'])->name('tasks.stage.update');

    // Recordings and solutions are worked on by the queue. The browser sends
    // them off and asks for the result, so these routes answer with JSON.
    Route::post('recordings', [RecordingController::class, 'store'])
        ->middleware('throttle:recordings')
        ->name('recordings.store');
    Route::get('recordings/{recording}', [RecordingController::class, 'show'])->name('recordings.show');

    // A note and a task each have their solutions; one controller serves both.
    Route::get('notes/{note}/solutions', [SolutionController::class, 'index'])->name('notes.solutions.index');
    Route::post('notes/{note}/solutions', [SolutionController::class, 'store'])
        ->middleware('throttle:solutions')
        ->name('notes.solutions.store');
    Route::get('tasks/{task}/solutions', [SolutionController::class, 'index'])->name('tasks.solutions.index');
    Route::post('tasks/{task}/solutions', [SolutionController::class, 'store'])
        ->middleware('throttle:solutions')
        ->name('tasks.solutions.store');
    Route::delete('solutions/{solution}', [SolutionController::class, 'destroy'])->name('solutions.destroy');
    Route::post('solutions/{solution}/messages', [SolutionMessageController::class, 'store'])
        ->middleware('throttle:solutions')
        ->name('solutions.messages.store');
});

require __DIR__.'/settings.php';
require __DIR__.'/calendar.php';

// An address without a language, such as /notes, forwards to /en/notes or /de/notes.
Route::fallback(LocaleRedirectController::class);
