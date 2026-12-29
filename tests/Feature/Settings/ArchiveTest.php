<?php

use App\Jobs\SyncTaskToCalendarJob;
use App\Models\CalendarConnection;
use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;

it('sends guests to the login page', function () {
    $this->get(route('archive.index'))->assertRedirect(route('login'));
});

it('lists the archived tasks of the user, the one archived last first', function () {
    $user = User::factory()->create();
    $first = Task::factory()->for($user)->create(['title' => 'Archived first']);
    $last = Task::factory()->for($user)->create(['title' => 'Archived last']);
    Task::factory()->for($user)->create(['title' => 'Still on the board']);
    Task::factory()->create(['title' => 'Of somebody else'])->delete();
    Note::factory()->for($user)->create()->delete();

    $this->travelTo(now()->subDay(), fn () => $first->delete());
    $last->delete();

    $this->actingAs($user)->get(route('archive.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Archive')
            ->where('kind', 'task')
            ->where('counts', ['task' => 2, 'note' => 1])
            ->where('daysUntilArchived', 7)
            ->where('monthsUntilNotesDeleted', 1)
            ->has('entries.data', 2)
            ->where('entries.data.0.title', 'Archived last')
            ->where('entries.data.1.title', 'Archived first')
            ->where('entries.data.0.archived_at', $last->fresh()->deleted_at->toIso8601String()));
});

it('lists the archived notes of the user when asked for them', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->create(['title' => 'Deleted note'])->delete();
    Note::factory()->for($user)->create(['title' => 'Still in the list']);
    Note::factory()->create()->delete();

    $this->actingAs($user)->get(route('archive.index', ['kind' => 'note']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('kind', 'note')
            ->has('entries.data', 1)
            ->where('entries.data.0.title', 'Deleted note'));
});

it('rejects a kind it does not know', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('archive.index', ['kind' => 'recordings']))
        ->assertSessionHasErrors('kind');
});

it('brings an archived note back into the notes', function () {
    $user = User::factory()->create();
    $note = Note::factory()->for($user)->create(['title' => 'Deleted by mistake']);
    $note->delete();

    $this->actingAs($user)
        ->from(route('archive.index', ['kind' => 'note']))
        ->post(route('notes.restoration.store', $note))
        ->assertRedirect(route('archive.index', ['kind' => 'note']))
        ->assertInertiaFlash('toast.message', 'The note is back in your notes.');

    expect($note->fresh()->trashed())->toBeFalse()
        ->and($user->notes()->get()->pluck('title')->all())->toBe(['Deleted by mistake']);
});

it('brings an archived task back onto the board where it stood', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->create(['started_at' => now()->subDay()]);
    $task->delete();

    $this->actingAs($user)
        ->post(route('tasks.restoration.store', $task))
        ->assertInertiaFlash('toast.message', 'The task is back in your tasks.');

    expect($task->fresh())
        ->trashed()->toBeFalse()
        ->started_at->not->toBeNull()
        ->completed_at->toBeNull();
});

it('reopens a finished task it brings back, so the nightly clean-up does not archive it again', function () {
    $user = User::factory()->create();
    $task = Task::factory()->for($user)->completed()->create(['completed_at' => now()->subDays(10)]);
    $task->delete();

    $this->actingAs($user)->post(route('tasks.restoration.store', $task));

    $this->artisan('tasks:archive-finished');

    expect($task->fresh())
        ->trashed()->toBeFalse()
        ->completed_at->toBeNull();
});

it('puts a restored task with a due date back into the connected calendars', function () {
    Queue::fake();
    $user = User::factory()->create();
    CalendarConnection::factory()->for($user)->connected()->create();
    $task = Task::factory()->for($user)->dueOn(now()->addDays(2))->create();
    $task->delete();
    $pushedBefore = Queue::pushed(SyncTaskToCalendarJob::class)->count();

    $this->actingAs($user)->post(route('tasks.restoration.store', $task));

    expect(Queue::pushed(SyncTaskToCalendarJob::class, fn (SyncTaskToCalendarJob $job) => $job->task->is($task)))
        ->toHaveCount($pushedBefore + 1);
});

it('restores only archived entries of the user', function (string $kind, Closure $makeEntry) {
    $user = User::factory()->create();
    $route = $kind === 'task' ? 'tasks.restoration.store' : 'notes.restoration.store';
    $othersEntry = $makeEntry(User::factory()->create());
    $othersEntry->delete();
    $openEntry = $makeEntry($user);

    $this->actingAs($user)->post(route($route, $othersEntry))->assertForbidden();
    $this->actingAs($user)->post(route($route, $openEntry))->assertForbidden();

    expect($othersEntry->fresh()->trashed())->toBeTrue();
})->with([
    'tasks' => ['task', fn (User $owner) => Task::factory()->for($owner)->create()],
    'notes' => ['note', fn (User $owner) => Note::factory()->for($owner)->create()],
]);

it('sends guests to the login page instead of restoring', function () {
    $task = Task::factory()->create();
    $task->delete();

    $this->post(route('tasks.restoration.store', $task))->assertRedirect(route('login'));

    expect($task->fresh()->trashed())->toBeTrue();
});
