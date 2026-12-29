<?php

use App\Data\SolutionDraft;
use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use App\Exceptions\SolutionSearchFailedException;
use App\Http\Requests\Solutions\StoreSolutionMessageRequest;
use App\Jobs\AnswerFollowUpJob;
use App\Jobs\FindSolutionJob;
use App\Models\Note;
use App\Models\Solution;
use App\Models\SolutionMessage;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

function userWithClaudeKey(): User
{
    return User::factory()->create(['claude_api_key' => 'sk-ant-api03-test_key-0123456789abcdef']);
}

function foundSolution(): SolutionDraft
{
    return new SolutionDraft(
        "1. Call the practice before noon.\n2. Ask for a corrected invoice.",
        [['title' => 'Patient rights', 'url' => 'https://example.org/rights']],
    );
}

it('requires a signed-in user', function () {
    $note = Note::factory()->create();

    $this->postJson(route('notes.solutions.store', $note))->assertUnauthorized();
    $this->getJson(route('notes.solutions.index', $note))->assertUnauthorized();
});

it('hands the search to the queue and answers at once', function () {
    Queue::fake();
    $note = Note::factory()->for(userWithClaudeKey())->create();

    $this->actingAs($note->user)->postJson(route('notes.solutions.store', $note))
        ->assertAccepted()
        ->assertJsonPath('data.status', 'searching')
        ->assertJsonPath('data.content', null)
        ->assertJsonPath('data.sources', []);

    Queue::assertPushed(FindSolutionJob::class, fn (FindSolutionJob $job) => $job->solution->solvable->is($note));
});

it('saves the solution Claude found with its sources', function () {
    $finder = findSolutionAs(foundSolution());
    $note = Note::factory()->for(userWithClaudeKey())->create();

    $this->actingAs($note->user)->postJson(route('notes.solutions.store', $note))->assertAccepted();

    expect($finder->searchedEntries)->toBe(["note:{$note->id}"])
        ->and($note->solutions()->sole())
        ->status->toBe(SolutionStatusEnum::Found)
        ->content->toBe("1. Call the practice before noon.\n2. Ask for a corrected invoice.")
        ->sources->toBe([['title' => 'Patient rights', 'url' => 'https://example.org/rights']]);
});

it('lists the solutions of a note, newest first', function () {
    $note = Note::factory()->for(userWithClaudeKey())->create();
    $older = $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Older']);
    $newer = $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Newer']);

    $this->actingAs($note->user)->getJson(route('notes.solutions.index', $note))
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.id', $newer->id)
        ->assertJsonPath('data.1.id', $older->id);
});

it('marks the solution as failed when the search fails', function () {
    findSolutionAs(SolutionSearchFailedException::becauseClaudeStopped('refusal'));
    $note = Note::factory()->for(userWithClaudeKey())->create();

    try {
        $this->actingAs($note->user)->postJson(route('notes.solutions.store', $note));
    } catch (SolutionSearchFailedException) {
        // The test queue runs the job inside the request, so its failure surfaces here.
    }

    expect($note->solutions()->sole()->status)->toBe(SolutionStatusEnum::Failed);
});

it('caps the searches one user may start in a day', function () {
    Queue::fake();
    config(['solutions.requests_per_day' => 2]);
    $user = userWithClaudeKey();
    [$first, $second, $third] = Note::factory()->for($user)->count(3)->create()->all();

    $this->actingAs($user)->postJson(route('notes.solutions.store', $first))->assertAccepted();
    $this->actingAs($user)->postJson(route('notes.solutions.store', $second))->assertAccepted();
    $this->actingAs($user)->postJson(route('notes.solutions.store', $third))->assertTooManyRequests();

    Queue::assertPushed(FindSolutionJob::class, 2);
});

it('does not search without a Claude API key', function () {
    Queue::fake();
    $note = Note::factory()->create();

    $this->actingAs($note->user)->postJson(route('notes.solutions.store', $note))
        ->assertJsonValidationErrors(['solution' => 'Add your Claude API key in the settings first.']);

    Queue::assertNothingPushed();
});

it('does not start a second search while one is running', function () {
    Queue::fake();
    $note = Note::factory()->for(userWithClaudeKey())->create();
    $note->solutions()->create();

    $this->actingAs($note->user)->postJson(route('notes.solutions.store', $note))
        ->assertJsonValidationErrors('solution');

    Queue::assertNothingPushed();
});

it('searches once per note', function () {
    Queue::fake();
    $note = Note::factory()->for(userWithClaudeKey())->create();
    $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Call them.']);

    $this->actingAs($note->user)->postJson(route('notes.solutions.store', $note))
        ->assertJsonValidationErrors(['solution' => 'This entry has a solution. Continue in its chat, or delete it to search again.']);

    Queue::assertNothingPushed();
});

it('deletes a solution', function () {
    $note = Note::factory()->for(userWithClaudeKey())->create();
    $solution = $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Call them.']);

    $this->actingAs($note->user)->deleteJson(route('solutions.destroy', $solution))->assertNoContent();

    expect(Solution::query()->count())->toBe(0);
});

it('deletes the solutions with their note', function () {
    $note = Note::factory()->create();
    $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Call them.']);

    // Removing the row for good; a plain delete() archives the note and keeps its solutions.
    $note->forceDelete();

    expect(Solution::query()->count())->toBe(0);
});

it('deletes the solutions with their user', function () {
    $user = userWithClaudeKey();
    Note::factory()->for($user)->create()->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'For a note.']);
    Task::factory()->for($user)->create()->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'For a task.']);
    $kept = Task::factory()->create()->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Of someone else.']);

    $user->delete();

    expect(Solution::query()->pluck('id')->all())->toBe([$kept->id]);
});

it('keeps the solutions of others out of reach', function () {
    $note = Note::factory()->for(userWithClaudeKey())->create();
    $solution = $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Call them.']);
    $stranger = userWithClaudeKey();

    $this->actingAs($stranger)->getJson(route('notes.solutions.index', $note))->assertForbidden();
    $this->actingAs($stranger)->postJson(route('notes.solutions.store', $note))->assertForbidden();
    $this->actingAs($stranger)->deleteJson(route('solutions.destroy', $solution))->assertForbidden();

    expect(Solution::query()->count())->toBe(1);
});

it('limits how many searches a user may start per minute', function () {
    Queue::fake();
    $user = userWithClaudeKey();

    foreach (range(1, 6) as $attempt) {
        $note = Note::factory()->for($user)->create();
        $this->actingAs($user)->postJson(route('notes.solutions.store', $note))->assertAccepted();
    }

    $this->actingAs($user)->postJson(route('notes.solutions.store', Note::factory()->for($user)->create()))
        ->assertTooManyRequests();
});

describe('the daily run', function () {
    /**
     * The entries that got a search, in the order the searches were queued.
     *
     * @return list<string>
     */
    function searchedEntries(): array
    {
        return Solution::query()->oldest('id')->get()
            ->map(fn (Solution $solution): string => "{$solution->solvable_type}:{$solution->solvable_id}")
            ->all();
    }

    it('queues a search for every note and open task without a solution', function () {
        Queue::fake();
        $user = userWithClaudeKey();
        $note = Note::factory()->for($user)->create();
        $openTask = Task::factory()->for($user)->create();
        $solved = Note::factory()->for($user)->create();
        $solved->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Done.']);
        $solvedTask = Task::factory()->for($user)->create();
        $solvedTask->solutions()->create(['status' => SolutionStatusEnum::Failed]);
        Task::factory()->for($user)->completed()->create();
        Note::factory()->create();
        Task::factory()->create();

        $this->artisan('solutions:queue-missing')
            ->expectsOutput('Queued 2 solution searches.')
            ->assertSuccessful();

        Queue::assertPushed(FindSolutionJob::class, 2);
        expect($note->solutions()->count())->toBe(1)
            ->and($openTask->solutions()->count())->toBe(1)
            ->and(Solution::query()->count())->toBe(4);
    });

    it('stops at the daily limit of a user, counted over notes and tasks together', function () {
        Queue::fake();
        $user = userWithClaudeKey();
        $user->update(['daily_solution_limit' => 3]);
        Note::factory()->for($user)->count(5)->create();
        Task::factory()->for($user)->count(5)->create();

        $this->artisan('solutions:queue-missing')->assertSuccessful();

        Queue::assertPushed(FindSolutionJob::class, 3);
    });

    it('searches important notes and tasks first when the limit does not cover all', function () {
        Queue::fake();
        $user = userWithClaudeKey();
        $user->update(['daily_solution_limit' => 2]);
        $importantTask = Task::factory()->for($user)->important()->create();
        Note::factory()->for($user)->count(3)->create();
        $importantNote = Note::factory()->for($user)->important()->create();
        Task::factory()->for($user)->dueOn(today())->create();

        $this->artisan('solutions:queue-missing')->assertSuccessful();

        expect(searchedEntries())->toEqualCanonicalizing(["task:{$importantTask->id}", "note:{$importantNote->id}"]);
    });

    it('searches what is due soonest next, and what has no due date last', function () {
        Queue::fake();
        $user = userWithClaudeKey();
        $user->update(['daily_solution_limit' => 3]);
        $note = Note::factory()->for($user)->create();
        $noDueDate = Task::factory()->for($user)->create();
        $dueLater = Task::factory()->for($user)->dueOn(today()->addDays(9))->create();
        $dueSoon = Task::factory()->for($user)->dueOn(today()->addDay())->create();
        $overdue = Task::factory()->for($user)->dueOn(today()->subDays(2))->create();

        $this->artisan('solutions:queue-missing')->assertSuccessful();

        expect(searchedEntries())
            ->toBe(["task:{$overdue->id}", "task:{$dueSoon->id}", "task:{$dueLater->id}"])
            ->and($note->solutions()->count() + $noDueDate->solutions()->count())->toBe(0);
    });

    it('orders notes and tasks as one list: important, then due soonest, then newest', function () {
        Queue::fake();
        $user = userWithClaudeKey();
        $user->update(['daily_solution_limit' => 10]);
        $oldNote = Note::factory()->for($user)->create(['created_at' => now()->subDays(3)]);
        $oldTask = Task::factory()->for($user)->create(['created_at' => now()->subDays(2)]);
        $newNote = Note::factory()->for($user)->create(['created_at' => now()->subDay()]);
        $dueTask = Task::factory()->for($user)->dueOn(today()->addDays(4))->create(['created_at' => now()->subDays(9)]);
        $importantNote = Note::factory()->for($user)->important()->create(['created_at' => now()->subDays(8)]);
        $importantDueTask = Task::factory()->for($user)->important()->dueOn(today()->addDays(30))->create();
        $importantTask = Task::factory()->for($user)->important()->create(['created_at' => now()->subDays(7)]);

        $this->artisan('solutions:queue-missing')->assertSuccessful();

        expect(searchedEntries())->toBe([
            // Important: the one with a due date, then the newest.
            "task:{$importantDueTask->id}",
            "task:{$importantTask->id}",
            "note:{$importantNote->id}",
            // The rest: the one with a due date, then the newest, notes and tasks mixed.
            "task:{$dueTask->id}",
            "note:{$newNote->id}",
            "task:{$oldTask->id}",
            "note:{$oldNote->id}",
        ]);
    });

    it('cuts that one list at the limit, not each kind on its own', function () {
        Queue::fake();
        $user = userWithClaudeKey();
        $user->update(['daily_solution_limit' => 2]);
        Note::factory()->for($user)->count(3)->create(['created_at' => now()->subDays(5)]);
        $newTasks = Task::factory()->for($user)->count(2)->create();

        $this->artisan('solutions:queue-missing')->assertSuccessful();

        expect(searchedEntries())->toEqualCanonicalizing($newTasks->map(fn (Task $task): string => "task:{$task->id}")->all());
    });

    it('skips users who set their daily limit to zero', function () {
        Queue::fake();
        $user = userWithClaudeKey();
        $user->update(['daily_solution_limit' => 0]);
        Note::factory()->for($user)->create();

        $this->artisan('solutions:queue-missing')->assertSuccessful();

        Queue::assertNothingPushed();
    });

    it('is scheduled once a day', function () {
        $this->artisan('schedule:list')->expectsOutputToContain('solutions:queue-missing');
    });
});

describe('on a task', function () {
    it('requires a signed-in user', function () {
        $task = Task::factory()->create();

        $this->postJson(route('tasks.solutions.store', $task))->assertUnauthorized();
        $this->getJson(route('tasks.solutions.index', $task))->assertUnauthorized();
    });

    it('searches for a task and saves what Claude found', function () {
        $finder = findSolutionAs(foundSolution());
        $task = Task::factory()->for(userWithClaudeKey())->create();
        // A note with the same ID: the search and the solution belong to the task.
        $note = Note::factory()->for($task->user)->create(['id' => $task->id]);

        $this->actingAs($task->user)->postJson(route('tasks.solutions.store', $task))
            ->assertAccepted()
            ->assertJsonPath('data.status', 'found');

        expect($finder->searchedEntries)->toBe(["task:{$task->id}"])
            ->and($task->solutions()->sole())
            ->status->toBe(SolutionStatusEnum::Found)
            ->sources->toBe([['title' => 'Patient rights', 'url' => 'https://example.org/rights']])
            ->and($note->solutions()->count())->toBe(0);
    });

    it('lists the solutions of the task only', function () {
        $task = Task::factory()->for(userWithClaudeKey())->create();
        $solution = $task->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'For the task']);
        Note::factory()->for($task->user)->create(['id' => $task->id])
            ->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'For the note']);

        $this->actingAs($task->user)->getJson(route('tasks.solutions.index', $task))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $solution->id);
        $this->actingAs($task->user)->getJson(route('notes.solutions.index', $task->id))
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.content', 'For the note');
    });

    it('searches once per task, and not without a key', function () {
        Queue::fake();
        $solved = Task::factory()->for(userWithClaudeKey())->create();
        $solved->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Call them.']);
        $withoutKey = Task::factory()->create();

        $this->actingAs($solved->user)->postJson(route('tasks.solutions.store', $solved))
            ->assertJsonValidationErrors('solution');
        $this->actingAs($withoutKey->user)->postJson(route('tasks.solutions.store', $withoutKey))
            ->assertJsonValidationErrors(['solution' => 'Add your Claude API key in the settings first.']);

        Queue::assertNothingPushed();
    });

    it('keeps the solutions of the tasks of others out of reach', function () {
        $task = Task::factory()->for(userWithClaudeKey())->create();
        $solution = $task->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Call them.']);
        $stranger = userWithClaudeKey();

        $this->actingAs($stranger)->getJson(route('tasks.solutions.index', $task))->assertForbidden();
        $this->actingAs($stranger)->postJson(route('tasks.solutions.store', $task))->assertForbidden();
        $this->actingAs($stranger)->deleteJson(route('solutions.destroy', $solution))->assertForbidden();
        $this->actingAs($stranger)->postJson(route('solutions.messages.store', $solution), ['content' => 'A question'])->assertForbidden();

        expect(Solution::query()->count())->toBe(1);
    });

    it('answers 404 for a task that does not exist', function () {
        $this->actingAs(userWithClaudeKey())->getJson(route('tasks.solutions.index', 999))->assertNotFound();
    });

    it('deletes the solutions and their chats with their task', function () {
        $task = Task::factory()->create();
        $task->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Call them.'])
            ->messages()->create(['role' => SolutionMessageRoleEnum::User, 'content' => 'A question']);

        // Removing the row for good; a plain delete() archives the task and keeps its solutions.
        $task->forceDelete();

        expect(Solution::query()->count())->toBe(0)
            ->and(SolutionMessage::query()->count())->toBe(0);
    });

    it('lets the owner chat on about the solution of a task', function () {
        findSolutionAs(new SolutionDraft('Then ask your insurer.', []));
        $solution = Task::factory()->for(userWithClaudeKey())->create()
            ->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Call the practice.']);

        $this->actingAs($solution->solvable->user)
            ->postJson(route('solutions.messages.store', $solution), ['content' => 'What if they refuse?'])
            ->assertAccepted();

        expect($solution->messages()->get()->last()->content)->toBe('Then ask your insurer.');
    });
});

describe('chat', function () {
    function solvedNote(): Solution
    {
        return Note::factory()->for(userWithClaudeKey())->create()
            ->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Call the practice.']);
    }

    it('hands a follow-up question to the queue and answers at once', function () {
        Queue::fake();
        $solution = solvedNote();

        $this->actingAs($solution->solvable->user)
            ->postJson(route('solutions.messages.store', $solution), ['content' => 'What if they refuse?'])
            ->assertAccepted()
            ->assertJsonPath('data.messages.0.role', 'user')
            ->assertJsonPath('data.messages.0.content', 'What if they refuse?')
            ->assertJsonPath('data.messages.1.role', 'assistant')
            ->assertJsonPath('data.messages.1.status', 'searching');

        Queue::assertPushed(AnswerFollowUpJob::class, fn (AnswerFollowUpJob $job) => $job->reply->solution_id === $solution->id);
    });

    it('adds the reply of Claude to the solution', function () {
        findSolutionAs(new SolutionDraft('Then ask your insurer.', [['title' => 'Insurer', 'url' => 'https://example.org/insurer']]));
        $solution = solvedNote();

        $this->actingAs($solution->solvable->user)
            ->postJson(route('solutions.messages.store', $solution), ['content' => 'What if they refuse?'])
            ->assertAccepted();

        expect($solution->messages()->get()->last())
            ->role->toBe(SolutionMessageRoleEnum::Assistant)
            ->status->toBe(SolutionStatusEnum::Found)
            ->content->toBe('Then ask your insurer.')
            ->sources->toBe([['title' => 'Insurer', 'url' => 'https://example.org/insurer']]);
    });

    it('marks the reply as failed when Claude cannot answer', function () {
        findSolutionAs(SolutionSearchFailedException::becauseAnswerWasEmpty());
        $solution = solvedNote();

        $this->actingAs($solution->solvable->user)
            ->postJson(route('solutions.messages.store', $solution), ['content' => 'What if they refuse?']);

        expect($solution->messages()->get()->last()->status)->toBe(SolutionStatusEnum::Failed);
    });

    it('validates the question', function (mixed $content) {
        Queue::fake();
        $solution = solvedNote();

        $this->actingAs($solution->solvable->user)
            ->postJson(route('solutions.messages.store', $solution), ['content' => $content])
            ->assertJsonValidationErrors('content');

        Queue::assertNothingPushed();
    })->with([
        'missing' => [null],
        'one letter' => ['a'],
        'too long' => [str_repeat('a', 1001)],
        'not text' => [['a list']],
    ]);

    it('does not accept a question while Claude is still answering', function () {
        Queue::fake();
        $solution = solvedNote();
        $user = $solution->solvable->user;

        $this->actingAs($user)->postJson(route('solutions.messages.store', $solution), ['content' => 'First question'])->assertAccepted();
        $this->actingAs($user)->postJson(route('solutions.messages.store', $solution), ['content' => 'Second question'])
            ->assertJsonValidationErrors('content');
    });

    it('does not accept a question before the solution is found or without a key', function () {
        Queue::fake();
        $searching = Note::factory()->for(userWithClaudeKey())->create()->solutions()->create();
        $withoutKey = Note::factory()->create()->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Done']);

        $this->actingAs($searching->solvable->user)
            ->postJson(route('solutions.messages.store', $searching), ['content' => 'A question'])
            ->assertJsonValidationErrors('content');
        $this->actingAs($withoutKey->solvable->user)
            ->postJson(route('solutions.messages.store', $withoutKey), ['content' => 'A question'])
            ->assertJsonValidationErrors('content');
    });

    it('closes the chat after twenty questions', function () {
        Queue::fake();
        $solution = solvedNote();
        $solution->messages()->createMany(array_fill(0, StoreSolutionMessageRequest::MAX_QUESTIONS_PER_SOLUTION, [
            'role' => SolutionMessageRoleEnum::User, 'content' => 'A question',
        ]));

        $this->actingAs($solution->solvable->user)
            ->postJson(route('solutions.messages.store', $solution), ['content' => 'One more'])
            ->assertJsonValidationErrors('content');
    });

    it('keeps the chat of another user closed', function () {
        Queue::fake();
        $solution = solvedNote();

        $this->postJson(route('solutions.messages.store', $solution), ['content' => 'A question'])->assertUnauthorized();
        $this->actingAs(userWithClaudeKey())
            ->postJson(route('solutions.messages.store', $solution), ['content' => 'A question'])
            ->assertForbidden();
    });

    it('deletes the chat with its solution', function () {
        $solution = solvedNote();
        $solution->messages()->create(['role' => SolutionMessageRoleEnum::User, 'content' => 'A question']);

        $this->actingAs($solution->solvable->user)->deleteJson(route('solutions.destroy', $solution))->assertNoContent();

        expect(SolutionMessage::query()->count())->toBe(0);
    });
});
