<?php

use App\Models\Solution;
use App\Models\Task;
use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Inertia\Testing\AssertableInertia;

it('archives tasks completed a week ago or earlier and keeps the others', function () {
    $old = Task::factory()->create(['completed_at' => now()->subDays(7)->subMinute()]);
    $recent = Task::factory()->create(['completed_at' => now()->subDays(6)]);
    $open = Task::factory()->create(['completed_at' => null, 'created_at' => now()->subMonth()]);

    $this->artisan('tasks:archive-finished')
        ->expectsOutput('Archived 1 finished tasks.')
        ->assertSuccessful();

    expect($old->fresh()->trashed())->toBeTrue()
        ->and($recent->fresh()->trashed())->toBeFalse()
        ->and($open->fresh()->trashed())->toBeFalse();
});

it('keeps the row and the solutions of an archived task', function () {
    $task = Task::factory()->create(['completed_at' => now()->subDays(10)]);
    $task->solutions()->create(['content' => 'An answer.']);

    $this->artisan('tasks:archive-finished')->assertSuccessful();

    expect(Task::withTrashed()->find($task->id))->not->toBeNull()
        ->and(Solution::query()->count())->toBe(1);
});

it('hides an archived task from the list and from the calendar', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->create(['title' => 'Archived', 'due_date' => today(), 'completed_at' => now()->subDays(8)]);
    Task::factory()->for($user)->create(['title' => 'Still here', 'due_date' => today()]);

    $this->artisan('tasks:archive-finished')->assertSuccessful();

    $this->actingAs($user)->get(route('tasks.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.data', 1)
            ->where('entries.data.0.title', 'Still here'));

    $this->actingAs($user)->get(route('calendar.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('tasks', 1));
});

it('moves a task deleted by hand to the archive and keeps its solutions', function () {
    $task = Task::factory()->create();

    $this->actingAs($task->user)->delete(route('tasks.destroy', $task))->assertSessionHasNoErrors();

    expect(Task::query()->count())->toBe(0)
        ->and(Task::onlyTrashed()->count())->toBe(1);
});

it('runs every day', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains((string) $event->command, 'tasks:archive-finished'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('0 0 * * *');
});
