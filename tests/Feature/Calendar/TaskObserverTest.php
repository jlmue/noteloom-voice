<?php

use App\Jobs\RemoveCalendarEventJob;
use App\Jobs\SyncTaskToCalendarJob;
use App\Models\CalendarConnection;
use App\Models\CalendarEvent;
use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Queue;

beforeEach(fn () => Queue::fake());

it('queues a sync per connected calendar when a task with a due date is created', function () {
    $user = User::factory()->create();
    $google = CalendarConnection::factory()->for($user)->connected()->create();
    $synology = CalendarConnection::factory()->for($user)->synology()->connected()->create();
    CalendarConnection::factory()->for($user)->outlook()->create();
    CalendarConnection::factory()->connected()->create();

    $this->actingAs($user)->post(route('tasks.store'), [
        'title' => 'Call the dentist', 'content' => 'Morning slot', 'is_important' => false, 'due_date' => '2027-03-15',
    ])->assertSessionHasNoErrors();

    Queue::assertPushed(SyncTaskToCalendarJob::class, 2);
    Queue::assertPushed(fn (SyncTaskToCalendarJob $job) => $job->calendar->is($google) && $job->task->title === 'Call the dentist');
    Queue::assertPushed(fn (SyncTaskToCalendarJob $job) => $job->calendar->is($synology));
});

it('queues nothing for what no calendar shows', function () {
    $user = User::factory()->create();
    CalendarConnection::factory()->for($user)->connected()->create();

    Note::factory()->for($user)->create();
    Task::factory()->for($user)->create();

    Queue::assertNothingPushed();
});

it('queues nothing for a user without a connected calendar', function () {
    $user = User::factory()->create();
    CalendarConnection::factory()->for($user)->create();

    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();

    Queue::assertNothingPushed();
});

it('queues a sync when a task is updated, completed or reopened', function () {
    $connection = CalendarConnection::factory()->connected()->create();
    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();

    $this->actingAs($connection->user);
    $this->put(route('tasks.update', $task), ['title' => 'New title', 'content' => 'Text', 'is_important' => true, 'due_date' => '2027-03-16']);
    $this->put(route('tasks.completion.store', $task));
    $this->delete(route('tasks.completion.destroy', $task));

    Queue::assertPushed(SyncTaskToCalendarJob::class, 4);
});

it('queues nothing when a save changed nothing', function () {
    $connection = CalendarConnection::factory()->connected()->create();
    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();

    $task->update(['title' => $task->title]);

    Queue::assertPushed(SyncTaskToCalendarJob::class, 1);
});

it('queues a sync that removes the event when a task loses its due date', function () {
    $connection = CalendarConnection::factory()->connected()->create();
    $other = CalendarConnection::factory()->for($connection->user)->synology()->connected()->create();
    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();
    CalendarEvent::query()->create(['task_id' => $task->id, 'calendar_connection_id' => $connection->id, 'external_id' => 'event-1']);

    $task->update(['due_date' => null]);

    // Two from the creation, one for the calendar that shows the task.
    Queue::assertPushed(SyncTaskToCalendarJob::class, 3);
    Queue::assertPushed(fn (SyncTaskToCalendarJob $job) => $job->calendar->is($connection) && ! $job->task->isScheduled());
});

it('queues the removal of every event before a task is deleted', function () {
    $connection = CalendarConnection::factory()->connected()->create();
    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();
    CalendarEvent::query()->create(['task_id' => $task->id, 'calendar_connection_id' => $connection->id, 'external_id' => 'event-1']);

    $this->actingAs($connection->user)->delete(route('tasks.destroy', $task))->assertSessionHasNoErrors();

    Queue::assertPushed(fn (RemoveCalendarEventJob $job) => $job->calendar->is($connection) && $job->externalId === 'event-1');
    expect(CalendarEvent::query()->count())->toBe(0);
});

it('queues no removal for a task no calendar shows', function () {
    $connection = CalendarConnection::factory()->connected()->create();
    $task = Task::factory()->for($connection->user)->create();

    $task->delete();

    Queue::assertNotPushed(RemoveCalendarEventJob::class);
});
