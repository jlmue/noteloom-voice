<?php

namespace App\Http\Controllers\Notes;

use App\Actions\Notes\RestoreNoteAction;
use App\Http\Controllers\Controller;
use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Brings an archived note back from the archive page.
 */
class NoteRestorationController extends Controller
{
    public function store(Note $note, RestoreNoteAction $restoreNote): RedirectResponse
    {
        Gate::authorize('restore', $note);

        $restoreNote->restoreNote($note);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The note is back in your notes.')]);

        return back();
    }
}
