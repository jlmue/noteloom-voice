<?php

use App\Enums\SolutionStatusEnum;
use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use Inertia\Testing\AssertableInertia;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function taskPayload(array $overrides = []): array
{
    return [
        'title' => 'Send the offer',
        'content' => 'To Ms Schneider, before her board meeting.',
        'is_important' => false,
        'due_date' => null,
        ...$overrides,
    ];
}

it('sends guests to the login page', function () {
    $this->get(route('tasks.index'))->assertRedirect(route('login'));
    $this->post(route('tasks.store'), taskPayload())->assertRedirect(route('login'));
});

it('lists open tasks by priority: important first, then the earliest due date', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->create(['title' => 'Normal, no due date']);
    Task::factory()->for($user)->dueOn(now()->addDays(2))->create(['title' => 'Normal, due soon']);
    Task::factory()->for($user)->important()->dueOn(now()->addDays(9))->create(['title' => 'Important, due later']);
    Task::factory()->for($user)->important()->dueOn(now()->addDay())->create(['title' => 'Important, due first']);
    Task::factory()->for($user)->important()->create(['title' => 'Important, no due date']);

    $this->actingAs($user)->get(route('tasks.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('tasks/Index')
            ->where('openCount', 5)
            ->where('entries.data.0.title', 'Important, due first')
            ->where('entries.data.1.title', 'Important, due later')
            ->where('entries.data.2.title', 'Important, no due date')
            ->where('entries.data.3.title', 'Normal, due soon')
            ->where('entries.data.4.title', 'Normal, no due date')
            ->where('filters', ['search' => '', 'important' => false, 'date' => '', 'solution' => false]));
});

it('hands a task to the page with its due date and its place on the board', function () {
    $task = Task::factory()->dueOn(now()->addDay())->completed()->create(['started_at' => now()->subHour()]);

    $this->actingAs($task->user)->get(route('tasks.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('entries.data.0', [
            'id' => $task->id,
            'title' => $task->title,
            'content' => $task->content,
            'is_important' => false,
            'due_date' => now()->addDay()->toDateString(),
            'started_at' => $task->started_at->toIso8601String(),
            'completed_at' => $task->completed_at->toIso8601String(),
            'created_at' => $task->created_at->toIso8601String(),
            'archived_at' => null,
        ]));
});

it('shows only the tasks of the user, without notes', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->create(['title' => 'My task']);
    Note::factory()->for($user)->create(['title' => 'My note']);
    Task::factory()->create(['title' => 'Task of someone else']);

    $this->actingAs($user)->get(route('tasks.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.data', 1)
            ->where('entries.data.0.title', 'My task'));
});

it('lists completed tasks after the open ones, the one completed last first', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->completed()->important()->create(['title' => 'Done earlier', 'completed_at' => now()->subDay()]);
    Task::factory()->for($user)->completed()->create(['title' => 'Done just now']);
    Task::factory()->for($user)->create(['title' => 'Open']);

    $this->actingAs($user)->get(route('tasks.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('openCount', 1)
            ->where('entries.data.0.title', 'Open')
            ->where('entries.data.1.title', 'Done just now')
            ->where('entries.data.2.title', 'Done earlier'));
});

it('loads the tasks twenty at a time', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->count(23)->create();

    $this->actingAs($user)->get(route('tasks.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('entries.data', 20));

    $this->actingAs($user)->get(route('tasks.index', ['page' => 2]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('entries.data', 3));
});

it('creates a task', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('tasks.index'))
        ->post(route('tasks.store'), taskPayload(['is_important' => true]))
        ->assertRedirect(route('tasks.index'))
        ->assertInertiaFlash('toast.type', 'success')
        // The page highlights the card of the new entry.
        ->assertInertiaFlash('createdEntry', ['kind' => 'task', 'id' => $user->tasks()->sole()->id]);

    expect($user->tasks()->sole())
        ->title->toBe('Send the offer')
        ->is_important->toBeTrue()
        ->due_date->toBeNull()
        ->started_at->toBeNull()
        ->completed_at->toBeNull()
        ->and($user->notes()->count())->toBe(0);
});

it('creates a task with a due date', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tasks.store'), taskPayload(['due_date' => '2026-12-18']))
        ->assertSessionHasNoErrors();

    expect($user->tasks()->sole()->due_date->toDateString())->toBe('2026-12-18');
});

it('rejects invalid tasks', function (array $overrides, string $field) {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('tasks.store'), taskPayload($overrides))
        ->assertSessionHasErrors($field);

    expect($user->tasks()->count())->toBe(0);
})->with([
    'missing title' => [['title' => ''], 'title'],
    'title too long' => [['title' => str_repeat('a', 121)], 'title'],
    'title not a string' => [['title' => ['a']], 'title'],
    'missing content' => [['content' => ''], 'content'],
    'content too long' => [['content' => str_repeat('a', 5001)], 'content'],
    'important not a boolean' => [['is_important' => 'maybe'], 'is_important'],
    'due date in the wrong format' => [['due_date' => '18.12.2026'], 'due_date'],
    'due date that does not exist' => [['due_date' => '2026-02-30'], 'due_date'],
    'due date far in the past' => [['due_date' => '1999-12-31'], 'due_date'],
    'due date far in the future' => [['due_date' => '2101-01-01'], 'due_date'],
]);

it('updates a task', function () {
    $task = Task::factory()->create();

    $this->actingAs($task->user)->from(route('tasks.index'))
        ->put(route('tasks.update', $task), taskPayload(['title' => 'Changed', 'is_important' => true, 'due_date' => '2026-12-18']))
        ->assertRedirect(route('tasks.index'));

    expect($task->refresh())
        ->title->toBe('Changed')
        ->is_important->toBeTrue()
        ->due_date->toDateString()->toBe('2026-12-18');
});

it('takes the due date off a task', function () {
    $task = Task::factory()->dueOn(now()->addDay())->create();

    $this->actingAs($task->user)->put(route('tasks.update', $task), taskPayload());

    expect($task->refresh()->due_date)->toBeNull();
});

it('keeps the place on the board when a task is edited', function () {
    $task = Task::factory()->completed()->create(['started_at' => now()->subHour()]);

    $this->actingAs($task->user)->put(route('tasks.update', $task), taskPayload(['title' => 'Edited']));

    expect($task->refresh())
        ->isCompleted()->toBeTrue()
        ->started_at->not->toBeNull();
});

it('deletes a task', function () {
    $task = Task::factory()->create();

    $this->actingAs($task->user)->from(route('tasks.index'))
        ->delete(route('tasks.destroy', $task))
        ->assertRedirect(route('tasks.index'))
        ->assertInertiaFlash('toast.message', 'Task moved to the archive.');

    // Gone from the lists, kept in the archive.
    expect(Task::query()->count())->toBe(0)
        ->and(Task::onlyTrashed()->count())->toBe(1);
});

it('forbids changing or deleting the task of another user', function () {
    $task = Task::factory()->create(['title' => 'Mine']);
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->put(route('tasks.update', $task), taskPayload())->assertForbidden();
    $this->actingAs($stranger)->delete(route('tasks.destroy', $task))->assertForbidden();

    expect($task->refresh()->title)->toBe('Mine');
});

it('completes and reopens a task', function () {
    $task = Task::factory()->create();

    $this->actingAs($task->user)->from(route('tasks.index'))
        ->put(route('tasks.completion.store', $task))
        ->assertRedirect(route('tasks.index'));

    expect($task->refresh()->isCompleted())->toBeTrue();

    $this->actingAs($task->user)->delete(route('tasks.completion.destroy', $task));

    expect($task->refresh()->isCompleted())->toBeFalse();
});

it('does not reach a note through the routes of the tasks', function () {
    $note = Note::factory()->create();

    $this->actingAs($note->user)->put(route('tasks.completion.store', $note->id))->assertNotFound();
    $this->actingAs($note->user)->put(route('tasks.stage.update', $note->id), ['stage' => 'done'])->assertNotFound();
    $this->actingAs($note->user)->put(route('tasks.update', $note->id), taskPayload())->assertNotFound();
    $this->actingAs($note->user)->delete(route('tasks.destroy', $note->id))->assertNotFound();

    expect(Note::query()->count())->toBe(1);
});

it('forbids completing the task of another user', function () {
    $task = Task::factory()->create();

    $this->actingAs(User::factory()->create())->put(route('tasks.completion.store', $task))->assertForbidden();

    expect($task->refresh()->isCompleted())->toBeFalse();
});

it('tells every page on which days around today an open task is due', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->dueOn(today())->count(2)->create();
    Task::factory()->for($user)->dueOn(today()->addDay())->create();
    Task::factory()->for($user)->dueOn(today()->subDay())->completed()->create();
    Task::factory()->for($user)->dueOn(today()->addDays(5))->create();
    Task::factory()->dueOn(today()->subDay())->create();

    $this->actingAs($user)->get(route('notes.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('openDueDates', [today()->toDateString(), today()->addDay()->toDateString()]));
});

it('searches tasks by title and content', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->create(['title' => 'Call the dentist', 'content' => 'About the invoice.']);
    Task::factory()->for($user)->create(['title' => 'Buy paint', 'content' => 'Ask the dentist next door.']);
    Task::factory()->for($user)->create(['title' => 'Renew the domain', 'content' => 'Before it expires.']);
    Note::factory()->for($user)->create(['title' => 'Dentist note', 'content' => 'Not a task.']);

    $this->actingAs($user)->get(route('tasks.index', ['search' => 'dentist']))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.data', 2)
            ->where('filters.search', 'dentist')
            ->where('openCount', 3));
});

describe('board', function () {
    it('moves a task between the columns of the board', function () {
        $task = Task::factory()->create();
        $move = fn (string $stage) => $this->actingAs($task->user)
            ->put(route('tasks.stage.update', $task), ['stage' => $stage])
            ->assertRedirect();

        $move('in_progress');
        expect($task->refresh())->started_at->not->toBeNull()->completed_at->toBeNull();

        $move('done');
        expect($task->refresh())->started_at->not->toBeNull()->completed_at->not->toBeNull();

        $move('in_progress');
        expect($task->refresh())->started_at->not->toBeNull()->completed_at->toBeNull();

        $move('todo');
        expect($task->refresh())->started_at->toBeNull()->completed_at->toBeNull();
    });

    it('rejects a column that does not exist', function (mixed $stage) {
        $task = Task::factory()->create();

        $this->actingAs($task->user)
            ->put(route('tasks.stage.update', $task), ['stage' => $stage])
            ->assertSessionHasErrors('stage');
    })->with([null, 'archived', 3]);

    it('only moves the tasks of the signed-in user', function () {
        $task = Task::factory()->create();

        $this->put(route('tasks.stage.update', $task), ['stage' => 'done'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->put(route('tasks.stage.update', $task), ['stage' => 'done'])->assertForbidden();

        expect($task->refresh()->completed_at)->toBeNull();
    });
});

describe('filters', function () {
    it('shows the tasks written on one day of the user, whatever the time zone of the server', function () {
        $user = User::factory()->create();
        // 23:30 UTC on the 14th is 00:30 on the 15th in Berlin.
        Task::factory()->for($user)->create(['title' => 'Just after midnight', 'created_at' => utcMoment('2026-12-14 23:30:00')]);
        Task::factory()->for($user)->create(['title' => 'Already the 16th', 'created_at' => utcMoment('2026-12-15 23:01:00')]);

        $this->actingAs($user)
            ->get(route('tasks.index', ['date' => '2026-12-15', 'timezone' => 'Europe/Berlin']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.title', 'Just after midnight')
                ->where('filters.date', '2026-12-15'));
    });

    it('filters the important tasks', function () {
        $user = User::factory()->create();
        Task::factory()->for($user)->important()->create(['title' => 'Important']);
        Task::factory()->for($user)->create(['title' => 'Ordinary']);

        $this->actingAs($user)->get(route('tasks.index', ['important' => 1]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.title', 'Important')
                ->where('filters.important', true));
    });

    it('shows only the tasks with a found solution', function () {
        $user = User::factory()->create();
        Task::factory()->for($user)->create(['title' => 'Solved'])
            ->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'An answer.']);
        Task::factory()->for($user)->create(['title' => 'Still searching'])
            ->solutions()->create();
        Note::factory()->for($user)->create(['title' => 'A solved note'])
            ->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'An answer.']);

        $this->actingAs($user)->get(route('tasks.index', ['solution' => 1]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.title', 'Solved')
                ->where('filters.solution', true));
    });

    it('does not take the solution of a note with the same ID for its own', function () {
        $user = User::factory()->create();
        $task = Task::factory()->for($user)->create(['title' => 'Unsolved task']);
        $note = Note::factory()->for($user)->create(['id' => $task->id]);
        $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'An answer.']);

        $this->actingAs($user)->get(route('tasks.index', ['solution' => 1]))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('entries.data', 0));
    });

    it('rejects a filter that is not valid', function (array $query, string $field) {
        $this->actingAs(User::factory()->create())
            ->get(route('tasks.index', $query))
            ->assertSessionHasErrors($field);
    })->with([
        'search too long' => [['search' => str_repeat('a', 101)], 'search'],
        'date in another format' => [['date' => '15.12.2026'], 'date'],
        'unknown time zone' => [['date' => '2026-12-15', 'timezone' => 'Mars/Olympus'], 'timezone'],
        'solution not a boolean' => [['solution' => 'maybe'], 'solution'],
    ]);
});
