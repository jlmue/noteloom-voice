<?php

use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use App\Jobs\RemoveCalendarEventJob;
use App\Models\CalendarConnection;
use App\Models\CalendarEvent;
use App\Models\Note;
use App\Models\Solution;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;

it('sends guests to the login page', function () {
    $this->post(route('tasks.note.store', Task::factory()->create()))->assertRedirect(route('login'));
});

it('makes a task a note that keeps its title, text, importance and the day it was written', function () {
    $task = Task::factory()->important()->dueOn(now()->addDay())->completed()->create([
        'title' => 'Renew the passport',
        'content' => 'Find out what to bring.',
        'started_at' => now()->subHour(),
        'created_at' => '2026-12-01 09:30:00',
    ]);

    $this->actingAs($task->user)->from(route('tasks.index'))
        ->post(route('tasks.note.store', $task))
        ->assertRedirect(route('notes.index'))
        ->assertInertiaFlash('toast.type', 'success')
        // The notes open and the card of the new note pulses once.
        ->assertInertiaFlash('createdEntry.kind', 'note');

    $note = $task->user->notes()->sole();

    // The due date and the place on the board have no column on a note.
    expect(Task::query()->count())->toBe(0)
        ->and($note)
        ->title->toBe('Renew the passport')
        ->content->toBe('Find out what to bring.')
        ->is_important->toBeTrue()
        ->created_at->toDateTimeString()->toBe('2026-12-01 09:30:00')
        ->and(array_keys($note->getAttributes()))->toBe(['id', 'user_id', 'is_important', 'created_at', 'updated_at', 'deleted_at']);
});

it('moves the solutions and their chats to the note', function () {
    $task = Task::factory()->create();
    $solution = $task->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Bring a photo.']);
    $solution->messages()->create(['role' => SolutionMessageRoleEnum::User, 'content' => 'Which size?']);

    $this->actingAs($task->user)->post(route('tasks.note.store', $task))->assertSessionHasNoErrors();

    $note = $task->user->notes()->sole();

    expect($note->solutions()->sole())
        ->id->toBe($solution->id)
        ->content->toBe('Bring a photo.')
        ->and($solution->refresh()->solvable->is($note))->toBeTrue()
        ->and($solution->messages()->sole()->content)->toBe('Which size?');
});

it('takes the task out of the connected calendars, the way deleting it does', function () {
    Queue::fake();
    $connection = CalendarConnection::factory()->connected()->create();
    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();
    CalendarEvent::query()->create(['task_id' => $task->id, 'calendar_connection_id' => $connection->id, 'external_id' => 'event-1']);

    $this->actingAs($task->user)->post(route('tasks.note.store', $task))->assertSessionHasNoErrors();

    Queue::assertPushed(fn (RemoveCalendarEventJob $job) => $job->calendar->is($connection) && $job->externalId === 'event-1');
    expect(CalendarEvent::query()->count())->toBe(0);
});

it('forbids making the task of another user a note', function () {
    $task = Task::factory()->create();
    $task->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Mine.']);

    $this->actingAs(User::factory()->create())->post(route('tasks.note.store', $task))->assertForbidden();

    expect(Task::query()->count())->toBe(1)
        ->and(Note::query()->count())->toBe(0)
        ->and(Solution::query()->sole()->solvable_type)->toBe('task');
});

it('answers 404 for a task that does not exist, also when a note has that ID', function () {
    $note = Note::factory()->create();

    $this->actingAs($note->user)->post(route('tasks.note.store', $note->id))->assertNotFound();

    expect(Note::query()->count())->toBe(1);
});

it('turns a note into a task and back without losing it', function () {
    $note = Note::factory()->important()->create(['title' => 'Round trip', 'created_at' => '2026-12-01 09:30:00']);
    $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Kept.']);
    $user = $note->user;

    $this->actingAs($user)->post(route('notes.task.store', $note), ['due_date' => '2026-12-18']);
    $this->actingAs($user)->post(route('tasks.note.store', $user->tasks()->sole()));

    expect($user->tasks()->count())->toBe(0)
        ->and($user->notes()->sole())
        ->title->toBe('Round trip')
        ->is_important->toBeTrue()
        ->created_at->toDateTimeString()->toBe('2026-12-01 09:30:00')
        ->and($user->notes()->sole()->solutions()->sole()->content)->toBe('Kept.');
});
