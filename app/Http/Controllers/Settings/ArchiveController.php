<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Notes\DeleteArchivedNotesAction;
use App\Actions\Notes\ListArchivedNotesAction;
use App\Actions\Tasks\ArchiveFinishedTasksAction;
use App\Actions\Tasks\ListArchivedTasksAction;
use App\Enums\EntryKindEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\IndexArchiveRequest;
use App\Http\Resources\NoteResource;
use App\Http\Resources\TaskResource;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The archive: deleted tasks and notes, and the finished tasks that left the
 * board, to look things up.
 */
class ArchiveController extends Controller
{
    public function index(IndexArchiveRequest $request, ListArchivedTasksAction $listArchivedTasks, ListArchivedNotesAction $listArchivedNotes): Response
    {
        $user = $request->user();
        $kind = $request->kind();

        return Inertia::render('settings/Archive', [
            'kind' => $kind->value,
            // Loaded page by page as the user scrolls, see <InfiniteScroll> in the page.
            'entries' => Inertia::scroll(fn () => $kind === EntryKindEnum::Task
                ? TaskResource::collection($listArchivedTasks->listArchivedTasks($user))
                : NoteResource::collection($listArchivedNotes->listArchivedNotes($user))),
            'counts' => [
                EntryKindEnum::Task->value => $listArchivedTasks->countArchivedTasks($user),
                EntryKindEnum::Note->value => $listArchivedNotes->countArchivedNotes($user),
            ],
            'daysUntilArchived' => ArchiveFinishedTasksAction::DAYS_UNTIL_ARCHIVED,
            'monthsUntilNotesDeleted' => DeleteArchivedNotesAction::MONTHS_IN_ARCHIVE,
        ]);
    }
}
