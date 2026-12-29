<?php

use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use App\Jobs\SyncTaskToCalendarJob;
use App\Models\CalendarConnection;
use App\Models\Note;
use App\Models\Solution;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

it('sends guests to the login page', function () {
    $this->post(route('notes.task.store', Note::factory()->create()))->assertRedirect(route('login'));
});

it('makes a note a task that keeps its title, text, importance and the day it was written', function () {
    $note = Note::factory()->important()->create([
        'title' => 'Renew the passport',
        'content' => 'Find out what to bring.',
        'created_at' => '2026-12-01 09:30:00',
    ]);

    $this->actingAs($note->user)->from(route('notes.index'))
        ->post(route('notes.task.store', $note))
        ->assertRedirect(route('tasks.index'))
        ->assertInertiaFlash('toast.type', 'success')
        // The tasks open and the card of the new task pulses once.
        ->assertInertiaFlash('createdEntry.kind', 'task');

    expect(Note::query()->count())->toBe(0)
        ->and($note->user->tasks()->sole())
        ->title->toBe('Renew the passport')
        ->content->toBe('Find out what to bring.')
        ->is_important->toBeTrue()
        ->due_date->toBeNull()
        ->started_at->toBeNull()
        ->completed_at->toBeNull()
        ->created_at->toDateTimeString()->toBe('2026-12-01 09:30:00');
});

it('gives the task the due date that was chosen', function () {
    $note = Note::factory()->create();

    $this->actingAs($note->user)
        ->post(route('notes.task.store', $note), ['due_date' => '2026-12-18'])
        ->assertSessionHasNoErrors();

    expect($note->user->tasks()->sole()->due_date->toDateString())->toBe('2026-12-18');
});

it('moves the solutions and their chats to the task', function () {
    $note = Note::factory()->create();
    $solution = $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Bring a photo.']);
    $solution->messages()->create(['role' => SolutionMessageRoleEnum::User, 'content' => 'Which size?']);
    $other = Note::factory()->for($note->user)->create()->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Other.']);

    $this->actingAs($note->user)->post(route('notes.task.store', $note))->assertSessionHasNoErrors();

    $task = $note->user->tasks()->sole();

    expect($task->solutions()->sole())
        ->id->toBe($solution->id)
        ->content->toBe('Bring a photo.')
        ->and($solution->refresh()->solvable->is($task))->toBeTrue()
        ->and($solution->messages()->sole()->content)->toBe('Which size?')
        ->and($other->refresh()->solvable_type)->toBe('note');
});

it('sends the new task to the connected calendars when it has a due date', function () {
    Queue::fake();
    $connection = CalendarConnection::factory()->connected()->create();
    $note = Note::factory()->for($connection->user)->create();

    $this->actingAs($note->user)->post(route('notes.task.store', $note), ['due_date' => '2027-03-15']);

    Queue::assertPushed(fn (SyncTaskToCalendarJob $job) => $job->task->is($note->user->tasks()->sole()) && $job->calendar->is($connection));
});

it('rejects a due date that is none and keeps the note', function (mixed $dueDate) {
    $note = Note::factory()->create();

    $this->actingAs($note->user)
        ->post(route('notes.task.store', $note), ['due_date' => $dueDate])
        ->assertSessionHasErrors('due_date');

    expect(Note::query()->count())->toBe(1)
        ->and(Task::query()->count())->toBe(0);
})->with([
    'another format' => ['18.12.2026'],
    'a day that does not exist' => ['2026-02-30'],
    'far in the past' => ['1999-12-31'],
    'far in the future' => ['2101-01-01'],
    'not a date' => [['2026-12-18']],
]);

it('forbids making the note of another user a task', function () {
    $note = Note::factory()->create();
    $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Mine.']);

    $this->actingAs(User::factory()->create())->post(route('notes.task.store', $note))->assertForbidden();

    expect(Note::query()->count())->toBe(1)
        ->and(Task::query()->count())->toBe(0)
        ->and(Solution::query()->sole()->solvable_type)->toBe('note');
});

it('answers 404 for a note that does not exist, also when a task has that ID', function () {
    $task = Task::factory()->create();

    $this->actingAs($task->user)->post(route('notes.task.store', $task->id))->assertNotFound();

    expect(Task::query()->count())->toBe(1);
});
