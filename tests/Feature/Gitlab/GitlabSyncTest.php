<?php

use App\Enums\GitlabErrorEnum;
use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use App\Models\CalendarConnection;
use App\Models\GitlabConnection;
use App\Models\Note;
use App\Models\Solution;
use App\Models\SolutionMessage;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Tests\Fakes\FakeGitlabServer;

const GITLAB_TEST_TOKEN = 'glpat-test-token-0123456789';

beforeEach(function () {
    $this->gitlab = FakeGitlabServer::start();
});

function syncNextGitlabTask(): void
{
    test()->artisan('gitlab:sync-next-task')->assertSuccessful();
}

/**
 * A solution Claude found for the task.
 */
function gitlabSolution(Task|Note $entry, string $content = 'Book the early slot.', array $sources = []): Solution
{
    return $entry->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => $content, 'sources' => $sources]);
}

function gitlabChatMessage(Solution $solution, SolutionMessageRoleEnum $role, ?string $content, SolutionStatusEnum $status = SolutionStatusEnum::Found): SolutionMessage
{
    return $solution->messages()->create(['role' => $role, 'status' => $status, 'content' => $content]);
}

/**
 * A task with a found solution and one question with its answer.
 */
function gitlabTaskWithChat(GitlabConnection $connection): Task
{
    $task = Task::factory()->for($connection->user)->create(['title' => 'Call the dentist']);
    $solution = gitlabSolution($task);
    gitlabChatMessage($solution, SolutionMessageRoleEnum::User, 'And on Fridays?');
    gitlabChatMessage($solution, SolutionMessageRoleEnum::Assistant, 'Fridays are closed.');

    return $task;
}

it('creates an issue with the marker and the due date', function () {
    $connection = GitlabConnection::factory()->create();
    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))
        ->create(['title' => 'Call the dentist', 'content' => 'Morning slot']);

    syncNextGitlabTask();

    Http::assertSent(fn (Request $request) => $request->url() === FakeGitlabServer::PROJECT_URL.'/issues'
        && $request->method() === 'POST'
        && $request->hasHeader('PRIVATE-TOKEN', GITLAB_TEST_TOKEN)
        && $request->data() === [
            'title' => 'Call the dentist',
            'description' => "Morning slot\n\n**Due:** 2027-03-15\n\n<!-- noteloom-task:{$task->id} -->",
            'due_date' => '2027-03-15',
        ]);

    expect($task->fresh()->gitlab_issue_iid)->toBe(1)
        ->and($this->gitlab->issues)->toHaveCount(1);
});

it('creates an issue without a due date for a task that has none', function () {
    $connection = GitlabConnection::factory()->create();
    $task = Task::factory()->for($connection->user)->create(['title' => 'Buy stamps', 'content' => 'Ten of them']);

    syncNextGitlabTask();

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->data() === ['title' => 'Buy stamps', 'description' => "Ten of them\n\n<!-- noteloom-task:{$task->id} -->"]);
});

it('sends every request to the API of the saved project and nowhere else', function () {
    $connection = GitlabConnection::factory()->create();
    gitlabTaskWithChat($connection);

    syncNextGitlabTask();

    $strangers = Http::recorded(fn (Request $request): bool => ! str_starts_with($request->url(), FakeGitlabServer::PROJECT_URL.'/')
        || ! $request->hasHeader('PRIVATE-TOKEN', GITLAB_TEST_TOKEN));

    expect($strangers)->toHaveCount(0)
        ->and($this->gitlab->countRequests())->toBeGreaterThan(0);
});

it('takes over an issue that already carries the marker of the task', function () {
    $connection = GitlabConnection::factory()->create();
    $task = Task::factory()->for($connection->user)->create();
    $this->gitlab->addIssue('Something else');
    $iid = $this->gitlab->addIssue("Created by an earlier run\n\n<!-- noteloom-task:{$task->id} -->");

    syncNextGitlabTask();

    Http::assertSent(fn (Request $request) => $request->method() === 'GET'
        && str_starts_with($request->url(), FakeGitlabServer::PROJECT_URL.'/issues?')
        && $request->data()['search'] === "noteloom-task:{$task->id}"
        && $request->data()['in'] === 'description');

    expect($task->fresh()->gitlab_issue_iid)->toBe($iid)
        ->and($this->gitlab->issues)->toHaveCount(2)
        ->and($this->gitlab->countRequests('POST'))->toBe(0);
});

it('does not take over the issue of a task whose number only starts the same', function () {
    $connection = GitlabConnection::factory()->create();
    $task = Task::factory()->for($connection->user)->create();
    $other = $this->gitlab->addIssue("Another task\n\n<!-- noteloom-task:{$task->id}2 -->");

    syncNextGitlabTask();

    expect($this->gitlab->issues)->toHaveCount(2)
        ->and($task->fresh()->gitlab_issue_iid)->not->toBe($other)
        ->and($this->gitlab->issues[$task->fresh()->gitlab_issue_iid]['description'])->toContain("<!-- noteloom-task:{$task->id} -->");
});

it('posts the solution and then the chat as comments, in order and with markers', function () {
    $connection = GitlabConnection::factory()->create();
    $task = Task::factory()->for($connection->user)->create();
    $solution = gitlabSolution($task, 'Book the early slot.', [['title' => 'Opening [hours]', 'url' => 'https://dentist.example.com/hours (new)']]);
    $question = gitlabChatMessage($solution, SolutionMessageRoleEnum::User, 'And on Fridays?');
    $answer = gitlabChatMessage($solution, SolutionMessageRoleEnum::Assistant, 'Fridays are closed.');

    syncNextGitlabTask();

    expect($this->gitlab->noteBodies(1))->toBe([
        "**Claude**\n\nBook the early slot.\n\n**Sources**\n\n- [Opening \\[hours\\]](https://dentist.example.com/hours%20%28new%29)\n\n<!-- noteloom-solution:{$solution->id} -->",
        "**You**\n\nAnd on Fridays?\n\n<!-- noteloom-message:{$question->id} -->",
        "**Claude**\n\nFridays are closed.\n\n<!-- noteloom-message:{$answer->id} -->",
    ]);

    expect($solution->fresh()->gitlab_note_id)->toBe($this->gitlab->notes[1][0]['id'])
        ->and($question->fresh()->gitlab_note_id)->toBe($this->gitlab->notes[1][1]['id'])
        ->and($answer->fresh()->gitlab_note_id)->toBe($this->gitlab->notes[1][2]['id']);
});

it('sends no POST on a second run, and no request at all', function () {
    $connection = GitlabConnection::factory()->create();
    gitlabTaskWithChat($connection);

    syncNextGitlabTask();
    $requests = $this->gitlab->countRequests();
    $posts = $this->gitlab->countRequests('POST');

    syncNextGitlabTask();
    syncNextGitlabTask();

    expect($posts)->toBe(4)
        ->and($this->gitlab->countRequests('POST'))->toBe($posts)
        ->and($this->gitlab->countRequests())->toBe($requests)
        ->and($this->gitlab->issues)->toHaveCount(1)
        ->and($this->gitlab->noteBodies(1))->toHaveCount(3);
});

it('creates nothing twice when every stored ID is lost', function () {
    $connection = GitlabConnection::factory()->create();
    $task = gitlabTaskWithChat($connection);
    syncNextGitlabTask();
    $noteIds = array_column($this->gitlab->notes[1], 'id');

    DB::table('tasks')->update(['gitlab_issue_iid' => null]);
    DB::table('solutions')->update(['gitlab_note_id' => null]);
    DB::table('solution_messages')->update(['gitlab_note_id' => null]);
    $posts = $this->gitlab->countRequests('POST');

    syncNextGitlabTask();

    $solution = $task->solutions()->sole();

    expect($this->gitlab->countRequests('POST'))->toBe($posts)
        ->and($this->gitlab->issues)->toHaveCount(1)
        ->and($this->gitlab->noteBodies(1))->toHaveCount(3)
        ->and($task->fresh()->gitlab_issue_iid)->toBe(1)
        ->and([$solution->gitlab_note_id, ...$solution->messages->pluck('gitlab_note_id')])->toBe($noteIds);
});

it('notes a comment that is already on the issue and posts only the missing ones', function () {
    $connection = GitlabConnection::factory()->create();
    $task = Task::factory()->for($connection->user)->create();
    $solution = gitlabSolution($task);
    $question = gitlabChatMessage($solution, SolutionMessageRoleEnum::User, 'And on Fridays?');
    $iid = $this->gitlab->addIssue("<!-- noteloom-task:{$task->id} -->");
    $existing = $this->gitlab->addNote($iid, "**Claude**\n\nEdited in GitLab.\n\n<!-- noteloom-solution:{$solution->id} -->");

    syncNextGitlabTask();

    expect($solution->fresh()->gitlab_note_id)->toBe($existing)
        ->and($this->gitlab->countRequests('POST'))->toBe(1)
        ->and($this->gitlab->noteBodies($iid))->toHaveCount(2)
        ->and($this->gitlab->noteBodies($iid)[1])->toContain("<!-- noteloom-message:{$question->id} -->");
});

it('reads every page of the comments before it posts', function () {
    $connection = GitlabConnection::factory()->create();
    $task = Task::factory()->for($connection->user)->create();
    $solution = gitlabSolution($task);
    $iid = $this->gitlab->addIssue("<!-- noteloom-task:{$task->id} -->");
    $this->gitlab->pageSize = 2;

    foreach (range(1, 4) as $number) {
        $this->gitlab->addNote($iid, "A comment written in GitLab, number {$number}");
    }

    $existing = $this->gitlab->addNote($iid, "**Claude**\n\nBook the early slot.\n\n<!-- noteloom-solution:{$solution->id} -->");

    syncNextGitlabTask();

    $pages = Http::recorded(fn (Request $request): bool => str_contains($request->url(), "/issues/{$iid}/notes"))
        ->map(fn (array $pair): string => (string) $pair[0]->data()['page'])->values()->all();

    expect($pages)->toBe(['1', '2', '3'])
        ->and($this->gitlab->countRequests('POST'))->toBe(0)
        ->and($solution->fresh()->gitlab_note_id)->toBe($existing);

    Http::assertSent(fn (Request $request) => str_contains($request->url(), '/notes') && (int) $request->data()['per_page'] === 100);
});

it('posts only what was added since the last run', function () {
    $connection = GitlabConnection::factory()->create();
    $task = gitlabTaskWithChat($connection);
    syncNextGitlabTask();

    $solution = $task->solutions()->sole();
    $question = gitlabChatMessage($solution, SolutionMessageRoleEnum::User, 'And on Saturdays?');
    $answer = gitlabChatMessage($solution, SolutionMessageRoleEnum::Assistant, null, SolutionStatusEnum::Searching);

    syncNextGitlabTask();

    expect($this->gitlab->noteBodies(1))->toHaveCount(4)
        ->and($this->gitlab->noteBodies(1)[3])->toBe("**You**\n\nAnd on Saturdays?\n\n<!-- noteloom-message:{$question->id} -->");

    $answer->update(['status' => SolutionStatusEnum::Found, 'content' => 'Open until noon.']);

    syncNextGitlabTask();
    syncNextGitlabTask();

    expect($this->gitlab->noteBodies(1))->toHaveCount(5)
        ->and($this->gitlab->noteBodies(1)[4])->toBe("**Claude**\n\nOpen until noon.\n\n<!-- noteloom-message:{$answer->id} -->");
});

it('skips solutions and replies that failed or are still searching', function () {
    $connection = GitlabConnection::factory()->create();
    $task = Task::factory()->for($connection->user)->create();
    $task->solutions()->create(['status' => SolutionStatusEnum::Failed]);
    $other = Task::factory()->for($connection->user)->create();
    $other->solutions()->create(['status' => SolutionStatusEnum::Searching]);
    $third = Task::factory()->for($connection->user)->create();
    $solution = gitlabSolution($third);
    gitlabChatMessage($solution, SolutionMessageRoleEnum::User, 'And on Fridays?');
    gitlabChatMessage($solution, SolutionMessageRoleEnum::Assistant, null, SolutionStatusEnum::Failed);
    gitlabChatMessage($solution, SolutionMessageRoleEnum::Assistant, null, SolutionStatusEnum::Searching);

    syncNextGitlabTask();
    syncNextGitlabTask();
    syncNextGitlabTask();

    expect($this->gitlab->issues)->toHaveCount(3)
        ->and($this->gitlab->noteBodies(1))->toBe([])
        ->and($this->gitlab->noteBodies(2))->toBe([])
        ->and($this->gitlab->noteBodies(3))->toHaveCount(2);

    // What never syncs does not keep its task in the queue.
    $requests = $this->gitlab->countRequests();
    syncNextGitlabTask();

    expect($this->gitlab->countRequests())->toBe($requests)
        ->and(Task::query()->needingGitlabSync()->count())->toBe(0);
});

it('syncs one task per run and takes the next one on the next run', function () {
    $connection = GitlabConnection::factory()->create();
    [$first, $second, $third] = Task::factory()->for($connection->user)->count(3)->create();

    $this->artisan('gitlab:sync-next-task')->expectsOutput('Synced 1 tasks to GitLab.')->assertSuccessful();

    expect($first->fresh()->gitlab_issue_iid)->toBe(1)
        ->and($second->fresh()->gitlab_issue_iid)->toBeNull()
        ->and($this->gitlab->countRequests('POST'))->toBe(1);

    syncNextGitlabTask();

    expect($second->fresh()->gitlab_issue_iid)->toBe(2)
        ->and($third->fresh()->gitlab_issue_iid)->toBeNull();

    syncNextGitlabTask();
    $this->artisan('gitlab:sync-next-task')->expectsOutput('Synced 0 tasks to GitLab.')->assertSuccessful();

    expect($third->fresh()->gitlab_issue_iid)->toBe(3)
        ->and($this->gitlab->issues)->toHaveCount(3);
});

it('syncs one task for every user who switched the sync on', function () {
    $first = GitlabConnection::factory()->create();
    $second = GitlabConnection::factory()->create();
    $ownTask = Task::factory()->for($first->user)->create();
    $otherTask = Task::factory()->for($second->user)->create();

    $this->artisan('gitlab:sync-next-task')->expectsOutput('Synced 2 tasks to GitLab.')->assertSuccessful();

    expect($ownTask->fresh()->gitlab_issue_iid)->not->toBeNull()
        ->and($otherTask->fresh()->gitlab_issue_iid)->not->toBeNull()
        ->and($this->gitlab->issues)->toHaveCount(2);
});

it('sends nothing while the sync is switched off', function () {
    $connection = GitlabConnection::factory()->disabled()->create();
    $task = gitlabTaskWithChat($connection);

    syncNextGitlabTask();

    Http::assertNothingSent();
    expect($task->fresh()->gitlab_issue_iid)->toBeNull()
        ->and($connection->fresh()->last_synced_at)->toBeNull();
});

it('sends nothing for a user without a connection', function () {
    Task::factory()->create();

    syncNextGitlabTask();

    Http::assertNothingSent();
});

it('leaves archived tasks alone', function () {
    $connection = GitlabConnection::factory()->create();
    $archived = Task::factory()->for($connection->user)->create();
    gitlabSolution($archived);
    $archived->delete();

    syncNextGitlabTask();

    Http::assertNothingSent();
    expect($archived->fresh()->gitlab_issue_iid)->toBeNull();
});

it('never syncs a note or its solution', function () {
    $connection = GitlabConnection::factory()->create();
    $note = Note::factory()->for($connection->user)->create();
    $solution = gitlabSolution($note);
    gitlabChatMessage($solution, SolutionMessageRoleEnum::User, 'And on Fridays?');

    syncNextGitlabTask();

    Http::assertNothingSent();
    expect($solution->fresh()->gitlab_note_id)->toBeNull();
});

it('does not mix up a note and a task that share an ID', function () {
    $connection = GitlabConnection::factory()->create();
    $note = Note::factory()->for($connection->user)->create();
    $task = Task::factory()->for($connection->user)->create();
    $noteSolution = gitlabSolution($note, 'For the note.');

    syncNextGitlabTask();

    expect($note->id)->toBe($task->id)
        ->and($this->gitlab->noteBodies(1))->toBe([])
        ->and($noteSolution->fresh()->gitlab_note_id)->toBeNull();
});

it('syncs a note that became a task', function () {
    $connection = GitlabConnection::factory()->create();
    $note = Note::factory()->for($connection->user)->create(['title' => 'Ask about the invoice']);
    $solution = gitlabSolution($note);

    $this->actingAs($connection->user)->post(route('notes.task.store', $note))->assertSessionHasNoErrors();
    syncNextGitlabTask();

    expect($this->gitlab->issues[1]['title'])->toBe('Ask about the invoice')
        ->and($this->gitlab->noteBodies(1))->toHaveCount(1)
        ->and($solution->fresh()->gitlab_note_id)->not->toBeNull();
});

it('notes the error, stays switched on and still succeeds when GitLab fails', function (int $status, GitlabErrorEnum $error) {
    Log::spy();
    $connection = GitlabConnection::factory()->create();
    $task = Task::factory()->for($connection->user)->create();
    $this->gitlab->failWithStatus = $status;

    $this->artisan('gitlab:sync-next-task')->expectsOutput('Synced 0 tasks to GitLab.')->assertSuccessful();

    $connection->refresh();

    expect($connection->last_error)->toBe($error)
        ->and($connection->is_enabled)->toBeTrue()
        ->and($connection->last_synced_at)->toBeNull()
        ->and($task->fresh()->gitlab_issue_iid)->toBeNull()
        ->and(DB::table('gitlab_connections')->value('last_error'))->toBe($error->value);

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context): bool {
        $logged = $message.json_encode($context);

        return ! str_contains($logged, GITLAB_TEST_TOKEN) && ! str_contains($logged, 'secret detail');
    });
})->with([
    'a wrong token' => [401, GitlabErrorEnum::Unauthorized],
    'a token without the rights' => [403, GitlabErrorEnum::Forbidden],
    'an unknown project' => [404, GitlabErrorEnum::NotFound],
    'too many requests' => [429, GitlabErrorEnum::RateLimited],
    'a server error' => [500, GitlabErrorEnum::ServerError],
    'a redirect, which is not followed' => [302, GitlabErrorEnum::Failed],
]);

it('notes that GitLab did not answer', function () {
    $connection = GitlabConnection::factory()->create();
    Task::factory()->for($connection->user)->create();
    $this->gitlab->isUnreachable = true;

    syncNextGitlabTask();

    expect($connection->fresh()->last_error)->toBe(GitlabErrorEnum::Unreachable)
        ->and($connection->fresh()->is_enabled)->toBeTrue();
});

it('never puts the token into an error description', function () {
    foreach (GitlabErrorEnum::cases() as $error) {
        expect($error->description())->not->toContain('glpat')->not->toBeEmpty();
    }
});

it('goes on with the other users when one GitLab fails', function () {
    $broken = GitlabConnection::factory()->create(['base_url' => 'https://gitlab.broken.example']);
    $working = GitlabConnection::factory()->create();
    Task::factory()->for($broken->user)->create();
    $task = Task::factory()->for($working->user)->create();

    $this->artisan('gitlab:sync-next-task')->expectsOutput('Synced 1 tasks to GitLab.')->assertSuccessful();

    expect($broken->fresh()->last_error)->toBe(GitlabErrorEnum::NotFound)
        ->and($working->fresh()->last_error)->toBeNull()
        ->and($task->fresh()->gitlab_issue_iid)->toBe(1);
});

it('notes the time of a sync and clears an earlier error', function () {
    $this->freezeSecond();
    $connection = GitlabConnection::factory()->create(['last_error' => GitlabErrorEnum::Unauthorized]);
    Task::factory()->for($connection->user)->create();

    syncNextGitlabTask();

    expect($connection->fresh()->last_error)->toBeNull()
        ->and($connection->fresh()->last_synced_at?->equalTo(now()))->toBeTrue();
});

it('finishes on the next run what a failed run left open, without posting anything twice', function () {
    $connection = GitlabConnection::factory()->create();
    $task = gitlabTaskWithChat($connection);
    $this->gitlab->failNotePostNumber = 2;

    syncNextGitlabTask();

    $solution = $task->solutions()->sole();

    expect($this->gitlab->noteBodies(1))->toHaveCount(1)
        ->and($solution->gitlab_note_id)->not->toBeNull()
        ->and($solution->messages->pluck('gitlab_note_id')->all())->toBe([null, null])
        ->and($connection->fresh()->last_error)->toBe(GitlabErrorEnum::ServerError);

    syncNextGitlabTask();
    syncNextGitlabTask();

    expect($this->gitlab->issues)->toHaveCount(1)
        ->and($this->gitlab->noteBodies(1))->toHaveCount(3)
        ->and($this->gitlab->noteBodies(1)[1])->toStartWith('**You**')
        ->and($this->gitlab->noteBodies(1)[2])->toStartWith('**Claude**')
        ->and($connection->fresh()->last_error)->toBeNull();
});

it('forgets the IDs of a task whose issue was deleted in GitLab and creates it anew', function () {
    $connection = GitlabConnection::factory()->create();
    $task = gitlabTaskWithChat($connection);
    $other = Task::factory()->for($connection->user)->create();
    syncNextGitlabTask();
    syncNextGitlabTask();

    $solution = $task->solutions()->sole();
    gitlabChatMessage($solution, SolutionMessageRoleEnum::User, 'And on Saturdays?');
    unset($this->gitlab->issues[1], $this->gitlab->notes[1]);

    syncNextGitlabTask();

    $solution->refresh();

    expect($task->fresh()->gitlab_issue_iid)->toBeNull()
        ->and($solution->gitlab_note_id)->toBeNull()
        ->and($solution->messages->pluck('gitlab_note_id')->filter()->all())->toBe([])
        ->and($other->fresh()->gitlab_issue_iid)->toBe(2)
        ->and($connection->fresh()->last_error)->toBeNull();

    syncNextGitlabTask();

    $iid = $task->fresh()->gitlab_issue_iid;

    expect($iid)->not->toBeNull()
        ->and($this->gitlab->noteBodies($iid))->toHaveCount(4)
        ->and($solution->fresh()->gitlab_note_id)->not->toBeNull();
});

it('does not queue a calendar sync or change the task when it notes the issue', function () {
    $connection = GitlabConnection::factory()->create();
    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create(['updated_at' => now()->subDay()]);
    CalendarConnection::factory()->for($connection->user)->connected()->create();
    $updatedAt = $task->fresh()->updated_at;
    Queue::fake();

    syncNextGitlabTask();

    Queue::assertNothingPushed();
    expect($task->fresh()->gitlab_issue_iid)->toBe(1)
        ->and($task->fresh()->updated_at?->equalTo($updatedAt))->toBeTrue();
});

it('runs every minute and never twice at once', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event): bool => str_contains((string) $event->command, 'gitlab:sync-next-task'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('* * * * *')
        ->and($events->first()->withoutOverlapping)->toBeTrue();
});
