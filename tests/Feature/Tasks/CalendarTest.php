<?php

use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

it('sends guests to the login page', function () {
    $this->get(route('calendar.index'))->assertRedirect(route('login'));
});

it('shows the current month without a choice', function () {
    $this->actingAs(User::factory()->create())->get(route('calendar.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('calendar/Index')
            ->where('month', now()->format('Y-m'))
            ->has('tasks', 0)
            ->where('unscheduledCount', 0));
});

it('lists the tasks due in the chosen month and the weeks it shares', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create(['title' => 'In the month']);
    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-02-28'))->create(['title' => 'In the first shown week']);
    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-04-06'))->create(['title' => 'On the last shown day']);
    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-05-01'))->create(['title' => 'Two months later']);
    Task::factory()->for($user)->create(['title' => 'No due date']);
    Note::factory()->for($user)->create(['title' => 'A plain note']);
    Task::factory()->dueOn(CarbonImmutable::parse('2027-03-15'))->create(['title' => 'Task of someone else']);

    $this->actingAs($user)->get(route('calendar.index', ['month' => '2027-03']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('month', '2027-03')
            ->has('tasks', 3)
            ->where('tasks.0.title', 'In the first shown week')
            ->where('tasks.1.title', 'In the month')
            ->where('tasks.2.title', 'On the last shown day')
            ->where('unscheduledCount', 1));
});

it('keeps completed tasks on their day', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->dueOn(CarbonImmutable::parse('2027-03-15'))->completed()->create(['title' => 'Done']);

    $this->actingAs($user)->get(route('calendar.index', ['month' => '2027-03']))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('tasks', 1));
});

it('shows a done task without a due date on the day it was completed', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->create(['title' => 'Done in March', 'completed_at' => '2027-03-10 14:00:00']);
    Task::factory()->for($user)->create(['title' => 'Done in June', 'completed_at' => '2027-06-10 14:00:00']);

    $this->actingAs($user)->get(route('calendar.index', ['month' => '2027-03']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('tasks', 1)
            ->where('tasks.0.title', 'Done in March')
            ->where('unscheduledCount', 0));
});

it('rejects a month that is none', function (string $month) {
    $this->actingAs(User::factory()->create())
        ->get(route('calendar.index', ['month' => $month]))
        ->assertSessionHasErrors('month');
})->with(['2027-13', 'march', '2027-03-15', '1999-12', '2101-01']);
