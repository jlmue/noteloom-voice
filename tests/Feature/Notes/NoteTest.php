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
function notePayload(array $overrides = []): array
{
    return [
        'title' => 'Ideas for the newsletter',
        'content' => 'Open with the studio move.',
        'is_important' => false,
        ...$overrides,
    ];
}

it('sends guests to the login page', function () {
    $this->get(route('notes.index'))->assertRedirect(route('login'));
    $this->post(route('notes.store'), notePayload())->assertRedirect(route('login'));
});

it('sends users with an unverified email to the verification notice', function () {
    $this->actingAs(User::factory()->unverified()->create())
        ->get(route('notes.index'))
        ->assertRedirect(route('verification.notice'));
});

it('redirects the home page to the notes', function () {
    $this->get('/en')->assertRedirect('/en/notes');
});

it('lists the notes of the user, newest first, and nobody else\'s', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->create(['title' => 'Older', 'created_at' => now()->subDay()]);
    $newer = Note::factory()->for($user)->create(['title' => 'Newer']);
    Note::factory()->create(['title' => 'From someone else']);

    $this->actingAs($user)->get(route('notes.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('notes/Index')
            ->where('total', 2)
            ->has('entries.data', 2)
            ->where('entries.data.1.title', 'Older')
            // A note has no due date and no completion: those belong to tasks.
            ->where('entries.data.0', [
                'id' => $newer->id,
                'title' => 'Newer',
                'content' => $newer->content,
                'is_important' => false,
                'created_at' => $newer->created_at->toIso8601String(),
                'archived_at' => null,
            ])
            ->where('filters', ['search' => '', 'important' => false, 'date' => '', 'solution' => false]));
});

it('keeps tasks out of the notes', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->create(['title' => 'A note']);
    Task::factory()->for($user)->create(['title' => 'A task']);

    $this->actingAs($user)->get(route('notes.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('total', 1)
            ->has('entries.data', 1)
            ->where('entries.data.0.title', 'A note'));
});

it('searches in the title and the content', function (string $search) {
    $user = User::factory()->create();
    Note::factory()->for($user)->create(['title' => 'Dentist invoice', 'content' => 'Ask for a corrected copy.']);
    Note::factory()->for($user)->create(['title' => 'Newsletter', 'content' => 'Open with the studio move.']);

    $this->actingAs($user)->get(route('notes.index', ['search' => $search]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.data', 1)
            ->where('entries.data.0.title', 'Dentist invoice')
            ->where('filters.search', $search));
})->with(['title' => 'dentist', 'content' => 'corrected']);

it('filters the important notes', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->important()->create(['title' => 'Important']);
    Note::factory()->for($user)->create(['title' => 'Ordinary']);

    $this->actingAs($user)->get(route('notes.index', ['important' => 1]))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('entries.data', 1)
            ->where('entries.data.0.title', 'Important')
            ->where('filters.important', true));
});

it('loads the notes twenty at a time', function () {
    $user = User::factory()->create();
    Note::factory()->for($user)->count(23)->create();

    $this->actingAs($user)->get(route('notes.index'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('total', 23)
            ->has('entries.data', 20));

    $this->actingAs($user)->get(route('notes.index', ['page' => 2]))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('entries.data', 3));
});

it('rejects a search term that is too long', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('notes.index', ['search' => str_repeat('a', 101)]))
        ->assertSessionHasErrors('search');
});

it('creates a note', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('notes.index'))
        ->post(route('notes.store'), notePayload(['is_important' => true]))
        ->assertRedirect(route('notes.index'))
        ->assertInertiaFlash('toast.type', 'success')
        // The page highlights the card of the new entry.
        ->assertInertiaFlash('createdEntry', ['kind' => 'note', 'id' => $user->notes()->sole()->id]);

    expect($user->notes()->sole())
        ->title->toBe('Ideas for the newsletter')
        ->is_important->toBeTrue()
        ->and($user->tasks()->count())->toBe(0);
});

it('creates a note and nothing else, whatever else is sent', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('notes.store'), notePayload(['type' => 'task', 'due_date' => '2026-12-18', 'completed_at' => '2026-12-18 10:00:00']))
        ->assertSessionHasNoErrors();

    expect($user->notes()->count())->toBe(1)
        ->and($user->tasks()->count())->toBe(0)
        ->and($user->notes()->sole()->getAttributes())->not->toHaveKeys(['type', 'due_date', 'completed_at']);
});

it('rejects invalid notes', function (array $overrides, string $field) {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('notes.store'), notePayload($overrides))
        ->assertSessionHasErrors($field);

    expect($user->notes()->count())->toBe(0);
})->with([
    'missing title' => [['title' => ''], 'title'],
    'title too long' => [['title' => str_repeat('a', 121)], 'title'],
    'title not a string' => [['title' => ['a']], 'title'],
    'missing content' => [['content' => ''], 'content'],
    'content too long' => [['content' => str_repeat('a', 5001)], 'content'],
    'important not a boolean' => [['is_important' => 'maybe'], 'is_important'],
]);

it('updates a note', function () {
    $note = Note::factory()->create();

    $this->actingAs($note->user)->from(route('notes.index'))
        ->put(route('notes.update', $note), notePayload(['title' => 'Changed', 'is_important' => true]))
        ->assertRedirect(route('notes.index'));

    expect($note->refresh())
        ->title->toBe('Changed')
        ->is_important->toBeTrue();
});

it('deletes a note', function () {
    $note = Note::factory()->create();

    $this->actingAs($note->user)->from(route('notes.index'))
        ->delete(route('notes.destroy', $note))
        ->assertRedirect(route('notes.index'));

    expect(Note::query()->count())->toBe(0);
});

it('forbids changing or deleting the note of another user', function () {
    $note = Note::factory()->create(['title' => 'Mine']);
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->put(route('notes.update', $note), notePayload())->assertForbidden();
    $this->actingAs($stranger)->delete(route('notes.destroy', $note))->assertForbidden();

    expect($note->refresh()->title)->toBe('Mine');
});

it('does not reach a task through the routes of the notes', function () {
    $task = Task::factory()->create();

    $this->actingAs($task->user)->put(route('notes.update', $task->id), notePayload())->assertNotFound();
    $this->actingAs($task->user)->delete(route('notes.destroy', $task->id))->assertNotFound();

    expect(Task::query()->count())->toBe(1);
});

describe('filters', function () {
    it('shows the notes written on one day of the user, whatever the time zone of the server', function () {
        $user = User::factory()->create();
        // 23:30 UTC on the 14th is 00:30 on the 15th in Berlin.
        Note::factory()->for($user)->create(['title' => 'Just after midnight', 'created_at' => utcMoment('2026-12-14 23:30:00')]);
        Note::factory()->for($user)->create(['title' => 'Late on the 15th', 'created_at' => utcMoment('2026-12-15 22:59:00')]);
        Note::factory()->for($user)->create(['title' => 'Already the 16th', 'created_at' => utcMoment('2026-12-15 23:01:00')]);

        $this->actingAs($user)
            ->get(route('notes.index', ['date' => '2026-12-15', 'timezone' => 'Europe/Berlin']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('entries.data', 2)
                ->where('entries.data.0.title', 'Late on the 15th')
                ->where('entries.data.1.title', 'Just after midnight')
                ->where('filters.date', '2026-12-15'));
    });

    it('shows only the notes with a found solution', function () {
        $user = User::factory()->create();
        Note::factory()->for($user)->create(['title' => 'Solved'])
            ->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'An answer.']);
        Note::factory()->for($user)->create(['title' => 'Search failed'])
            ->solutions()->create(['status' => SolutionStatusEnum::Failed]);
        Note::factory()->for($user)->create(['title' => 'Never searched']);

        $this->actingAs($user)->get(route('notes.index', ['solution' => 1]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.title', 'Solved')
                ->where('filters.solution', true));
    });

    it('does not take the solution of a task with the same ID for its own', function () {
        $user = User::factory()->create();
        $note = Note::factory()->for($user)->create(['title' => 'Unsolved note']);
        $task = Task::factory()->for($user)->create(['id' => $note->id]);
        $task->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'An answer.']);

        $this->actingAs($user)->get(route('notes.index', ['solution' => 1]))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('entries.data', 0));
    });

    it('combines the filters', function () {
        $user = User::factory()->create();
        Note::factory()->for($user)->create(['title' => 'Solved today'])
            ->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'An answer.']);
        Note::factory()->for($user)->create(['title' => 'Solved last week', 'created_at' => now()->subWeek()])
            ->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'An answer.']);
        Note::factory()->for($user)->create(['title' => 'Unsolved today']);

        $this->actingAs($user)
            ->get(route('notes.index', ['solution' => 1, 'date' => today()->toDateString()]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('entries.data', 1)
                ->where('entries.data.0.title', 'Solved today'));
    });

    it('rejects a filter that is not valid', function (array $query, string $field) {
        $this->actingAs(User::factory()->create())
            ->get(route('notes.index', $query))
            ->assertSessionHasErrors($field);
    })->with([
        'date in another format' => [['date' => '15.12.2026'], 'date'],
        'date that does not exist' => [['date' => '2026-02-31'], 'date'],
        'unknown time zone' => [['date' => '2026-12-15', 'timezone' => 'Mars/Olympus'], 'timezone'],
        'solution not a boolean' => [['solution' => 'maybe'], 'solution'],
    ]);
});
