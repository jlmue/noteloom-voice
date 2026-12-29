<?php

namespace App\Http\Controllers\Notes;

use App\Actions\Notes\CreateNoteAction;
use App\Actions\Notes\DeleteNoteAction;
use App\Actions\Notes\ListNotesAction;
use App\Actions\Notes\UpdateNoteAction;
use App\Enums\EntryKindEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Entries\IndexEntriesRequest;
use App\Http\Requests\Notes\StoreNoteRequest;
use App\Http\Requests\Notes\UpdateNoteRequest;
use App\Http\Resources\NoteResource;
use App\Models\Note;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class NoteController extends Controller
{
    public function index(IndexEntriesRequest $request, ListNotesAction $listNotes): Response
    {
        $filters = $request->toFilters();

        return Inertia::render('notes/Index', [
            // Loaded page by page as the user scrolls, see <InfiniteScroll> in the page.
            'entries' => Inertia::scroll(fn () => NoteResource::collection($listNotes->listNotes($request->user(), $filters))),
            'total' => $listNotes->countNotes($request->user()),
            'filters' => $filters->toArray(),
        ]);
    }

    public function store(StoreNoteRequest $request, CreateNoteAction $createNote): RedirectResponse
    {
        $note = $createNote->createNote($request->user(), $request->toNoteData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note saved.')]);
        // The new card pulses once; a note and a task can share an ID, so the kind goes with it.
        Inertia::flash('createdEntry', ['kind' => EntryKindEnum::Note->value, 'id' => $note->id]);

        return back();
    }

    public function update(UpdateNoteRequest $request, Note $note, UpdateNoteAction $updateNote): RedirectResponse
    {
        $updateNote->updateNote($note, $request->toNoteData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Changes saved.')]);

        return back();
    }

    public function destroy(Note $note, DeleteNoteAction $deleteNote): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $deleteNote->deleteNote($note);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Note moved to the archive.')]);

        return back();
    }
}
