<?php

use App\Enums\RoleEnum;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;

it('sends guests to the login page', function () {
    $this->get(route('timeline.index'))->assertRedirect(route('login'));
});

it('keeps the timeline from business users', function () {
    $this->actingAs(User::factory()->withRole(RoleEnum::BusinessUser)->create())
        ->get(route('timeline.index'))
        ->assertForbidden();
});

it('shows managers and superadmins the timeline', function (RoleEnum $role) {
    $this->actingAs(User::factory()->withRole($role)->create())
        ->get(route('timeline.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page->component('timeline/Index'));
})->with([RoleEnum::Manager, RoleEnum::Superadmin]);

it('starts on the Monday of the current week without a choice', function () {
    $this->travelTo(CarbonImmutable::parse('2027-03-18 10:00'));

    $this->actingAs(User::factory()->withRole(RoleEnum::Manager)->create())
        ->get(route('timeline.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('from', '2027-03-15')
            ->where('weeks', 4));
});

it('starts on the Monday of the chosen day', function () {
    $this->actingAs(User::factory()->withRole(RoleEnum::Manager)->create())
        ->get(route('timeline.index', ['from' => '2027-03-20']))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('from', '2027-03-15'));
});

it('lists every user with the tasks due in the four weeks, the earliest first', function () {
    $manager = User::factory()->withRole(RoleEnum::Manager)->create(['name' => 'Mia Manager']);
    $ben = User::factory()->create(['name' => 'Ben']);
    $anna = User::factory()->create(['name' => 'Anna']);
    User::factory()->create(['name' => 'Nobody due']);

    Task::factory()->for($ben)->dueOn(CarbonImmutable::parse('2027-04-11'))->create(['title' => 'Last day']);
    Task::factory()->for($ben)->dueOn(CarbonImmutable::parse('2027-03-15'))->completed()->create(['title' => 'First day, done']);
    Task::factory()->for($ben)->dueOn(CarbonImmutable::parse('2027-04-12'))->create(['title' => 'A day too late']);
    Task::factory()->for($ben)->dueOn(CarbonImmutable::parse('2027-03-14'))->create(['title' => 'A day too early']);
    Task::factory()->for($ben)->create(['title' => 'No due date']);
    Task::factory()->for($anna)->dueOn(CarbonImmutable::parse('2027-03-20'))->create(['title' => 'Anna’s task']);
    Task::factory()->for($anna)->dueOn(CarbonImmutable::parse('2027-03-21'))->create()->delete();

    $this->actingAs($manager)->get(route('timeline.index', ['from' => '2027-03-15']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('users', 2)
            ->where('users.0.name', 'Anna')
            ->has('users.0.tasks', 1)
            ->where('users.1.name', 'Ben')
            ->where('users.1.tasks.0.title', 'First day, done')
            ->where('users.1.tasks.1.title', 'Last day')
            ->has('users.1.tasks', 2)
            ->missing('users.0.email'));
});

it('rejects a start that is not a day', function (string $from) {
    $this->actingAs(User::factory()->withRole(RoleEnum::Manager)->create())
        ->get(route('timeline.index', ['from' => $from]))
        ->assertSessionHasErrors('from');
})->with(['2027-03', 'next monday', '1999-12-31']);

it('narrows the timeline to the chosen users, important tasks and tasks still due', function () {
    $manager = User::factory()->withRole(RoleEnum::Manager)->create(['name' => 'Mia Manager']);
    $ben = User::factory()->create(['name' => 'Ben']);
    $anna = User::factory()->create(['name' => 'Anna']);
    $due = CarbonImmutable::parse('2027-03-17');

    Task::factory()->for($ben)->dueOn($due)->important()->create(['title' => 'Important and open']);
    Task::factory()->for($ben)->dueOn($due)->important()->completed()->create(['title' => 'Important but done']);
    Task::factory()->for($ben)->dueOn($due)->create(['title' => 'Open but not important']);
    Task::factory()->for($anna)->dueOn($due)->important()->create(['title' => 'Anna’s important task']);

    $this->actingAs($manager)
        ->get(route('timeline.index', ['from' => '2027-03-15', 'users' => [$ben->id], 'important' => 1, 'open' => 1]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters', ['users' => [$ben->id], 'important' => true, 'open' => true])
            ->has('users', 1)
            ->where('users.0.name', 'Ben')
            ->has('users.0.tasks', 1)
            ->where('users.0.tasks.0.title', 'Important and open'));
});

it('offers everyone as a person to filter by, without tasks or account data', function () {
    $manager = User::factory()->withRole(RoleEnum::Manager)->create(['name' => 'Mia Manager']);
    User::factory()->create(['name' => 'Nobody due']);

    $this->actingAs($manager)->get(route('timeline.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('filters', ['users' => [], 'important' => false, 'open' => false])
            ->has('people', 2)
            ->where('people.0.name', 'Mia Manager')
            ->where('people.1.name', 'Nobody due')
            ->missing('people.0.tasks')
            ->missing('people.0.email'));
});

it('rejects users that do not exist', function (mixed $users) {
    $this->actingAs(User::factory()->withRole(RoleEnum::Manager)->create())
        ->get(route('timeline.index', ['users' => $users]))
        ->assertSessionHasErrors();
})->with([[[999_999]], [['ben']], ['ben']]);
