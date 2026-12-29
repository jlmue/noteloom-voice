<?php

use App\Enums\GitlabErrorEnum;
use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use App\Models\GitlabConnection;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

const VALID_GITLAB_TOKEN = 'glpat-valid-test-token-0123456789';

beforeEach(function () {
    Http::preventStrayRequests();
    // The page itself is rendered in the browser; no server-side rendering in tests.
    Http::fake(['*/__inertia_ssr' => Http::response(null, 404)]);
});

/**
 * What the profile form sends, with the given changes.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function gitlabForm(array $overrides = []): array
{
    return [
        'base_url' => 'https://gitlab.example.com',
        'project' => 'team/tasks',
        'token' => VALID_GITLAB_TOKEN,
        'is_enabled' => true,
        ...$overrides,
    ];
}

/**
 * A task of the user that is fully synced: issue, solution and one message.
 */
function syncedGitlabTask(User $user): Task
{
    $task = Task::factory()->for($user)->create();
    $solution = $task->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'An answer.']);
    $solution->messages()->create(['role' => SolutionMessageRoleEnum::User, 'content' => 'A question.']);

    DB::table('tasks')->where('id', $task->id)->update(['gitlab_issue_iid' => 7]);
    DB::table('solutions')->update(['gitlab_note_id' => 70]);
    DB::table('solution_messages')->update(['gitlab_note_id' => 71]);

    return $task;
}

/**
 * The IDs stored for the task, its solution and its message.
 *
 * @return list<int|null>
 */
function storedGitlabIds(Task $task): array
{
    $solution = $task->solutions()->sole();

    return [
        Task::withTrashed()->findOrFail($task->id)->gitlab_issue_iid,
        $solution->gitlab_note_id,
        $solution->messages()->sole()->gitlab_note_id,
    ];
}

it('sends guests to the login page', function () {
    $this->put(route('gitlab-connection.update'), gitlabForm())->assertRedirect(route('login'));
    $this->delete(route('gitlab-connection.destroy'))->assertRedirect(route('login'));

    expect(GitlabConnection::query()->count())->toBe(0);
});

it('saves the connection with the token encrypted and hidden', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('profile.edit'))
        ->put(route('gitlab-connection.update'), gitlabForm(['base_url' => 'https://gitlab.example.com/']))
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    $connection = $user->gitlabConnection()->sole();
    $stored = DB::table('gitlab_connections')->value('token');

    expect($connection->token)->toBe(VALID_GITLAB_TOKEN)
        ->and($connection->base_url)->toBe('https://gitlab.example.com')
        ->and($connection->project)->toBe('team/tasks')
        ->and($connection->is_enabled)->toBeTrue()
        ->and($stored)->not->toContain('glpat')
        ->and($connection->toArray())->not->toHaveKey('token');

    // Saving does not check the connection against GitLab.
    Http::assertNothingSent();
});

it('tells the profile page that a token is saved, never the token', function () {
    $connection = GitlabConnection::factory()->create(['token' => VALID_GITLAB_TOKEN, 'last_error' => GitlabErrorEnum::Unauthorized, 'last_synced_at' => now()]);

    $response = $this->actingAs($connection->user)->get(route('profile.edit'))
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('gitlabConnection.base_url', 'https://gitlab.example.com')
            ->where('gitlabConnection.project', 'team/tasks')
            ->where('gitlabConnection.has_token', true)
            ->where('gitlabConnection.is_enabled', true)
            ->where('gitlabConnection.last_error', 'unauthorized')
            ->where('gitlabConnection.last_error_label', 'GitLab did not accept the access token. Check it or save a new one.')
            ->has('gitlabConnection.last_synced_at')
            ->missing('gitlabConnection.token')
            ->missing('auth.user.gitlab_connection'));

    expect($response->getContent())->not->toContain(VALID_GITLAB_TOKEN)->not->toContain('glpat');
});

it('explains the last sync error in the language of the page', function () {
    $connection = GitlabConnection::factory()->create(['last_error' => GitlabErrorEnum::Forbidden]);

    $this->actingAs($connection->user)->get('/de/settings/profile')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('gitlabConnection.last_error', 'forbidden')
            ->where('gitlabConnection.last_error_label', __('The access token may not create issues in this project. It needs the scope “api” and at least the Reporter role.', [], 'de')));
});

it('shows a user without a connection none, and never the one of somebody else', function () {
    GitlabConnection::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('profile.edit'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('gitlabConnection', null));
});

it('switches the sync off and on again without the token being typed again', function () {
    $connection = GitlabConnection::factory()->create(['token' => VALID_GITLAB_TOKEN]);
    $user = $connection->user;

    $this->actingAs($user)->put(route('gitlab-connection.update'), gitlabForm(['token' => '', 'is_enabled' => false]))
        ->assertSessionHasNoErrors();

    expect($connection->refresh()->is_enabled)->toBeFalse()
        ->and($connection->token)->toBe(VALID_GITLAB_TOKEN);

    $this->actingAs($user)->put(route('gitlab-connection.update'), gitlabForm(['token' => null, 'is_enabled' => true]))
        ->assertSessionHasNoErrors();

    expect($connection->refresh()->is_enabled)->toBeTrue()
        ->and($connection->token)->toBe(VALID_GITLAB_TOKEN)
        ->and(GitlabConnection::query()->count())->toBe(1);
});

it('replaces the token and clears an earlier error', function () {
    $connection = GitlabConnection::factory()->create(['last_error' => GitlabErrorEnum::Unauthorized]);

    $this->actingAs($connection->user)->put(route('gitlab-connection.update'), gitlabForm())->assertSessionHasNoErrors();

    expect($connection->refresh()->token)->toBe(VALID_GITLAB_TOKEN)
        ->and($connection->last_error)->toBeNull();
});

it('wants the token again when the address changes', function () {
    $connection = GitlabConnection::factory()->create();

    $this->actingAs($connection->user)
        ->put(route('gitlab-connection.update'), gitlabForm(['base_url' => 'https://gitlab.other.example', 'token' => '']))
        ->assertSessionHasErrors('token');

    expect($connection->refresh()->base_url)->toBe('https://gitlab.example.com');
});

it('rejects what is no GitLab connection', function (array $overrides, string $field) {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('gitlab-connection.update'), gitlabForm($overrides))
        ->assertSessionHasErrors($field);

    expect(GitlabConnection::query()->count())->toBe(0);
})->with([
    'no address' => [['base_url' => ''], 'base_url'],
    'an address without TLS' => [['base_url' => 'http://gitlab.example.com'], 'base_url'],
    'no address at all' => [['base_url' => 'gitlab'], 'base_url'],
    'an address with credentials' => [['base_url' => 'https://user:secret@gitlab.example.com'], 'base_url'],
    'an address with a query' => [['base_url' => 'https://gitlab.example.com?next=1'], 'base_url'],
    'this machine' => [['base_url' => 'https://localhost'], 'base_url'],
    'the link-local range' => [['base_url' => 'https://169.254.169.254'], 'base_url'],
    'an address that is too long' => [['base_url' => 'https://gitlab.example.com/'.str_repeat('a', 240)], 'base_url'],
    'an address as a list' => [['base_url' => ['https://gitlab.example.com']], 'base_url'],
    'no project' => [['project' => ''], 'project'],
    'a project name without its group' => [['project' => 'tasks'], 'project'],
    'a project with spaces' => [['project' => 'team/my tasks'], 'project'],
    'a project that leaves the path' => [['project' => '../../users'], 'project'],
    'a project as an address' => [['project' => 'https://gitlab.example.com/team/tasks'], 'project'],
    'a project ID of zero' => [['project' => '0'], 'project'],
    'a project that is too long' => [['project' => 'team/'.str_repeat('a', 251)], 'project'],
    'no token' => [['token' => ''], 'token'],
    'a short token' => [['token' => 'glpat-123'], 'token'],
    'a token that is too long' => [['token' => 'glpat-'.str_repeat('a', 250)], 'token'],
    'a token with spaces' => [['token' => 'glpat-AbCdEf 0123456789 xyz'], 'token'],
    'a token as a list' => [['token' => [VALID_GITLAB_TOKEN]], 'token'],
    'no switch' => [['is_enabled' => null], 'is_enabled'],
    'a switch that is neither on nor off' => [['is_enabled' => 'maybe'], 'is_enabled'],
]);

it('accepts a project by its ID or by its path', function (string $project) {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('gitlab-connection.update'), gitlabForm(['project' => $project]))
        ->assertSessionHasNoErrors();

    expect($user->gitlabConnection()->sole()->project)->toBe($project);
})->with(['42', 'team/tasks', 'group/sub-group/my.project_1']);

it('removes the connection and keeps the stored IDs', function () {
    $connection = GitlabConnection::factory()->create();
    $task = syncedGitlabTask($connection->user);

    $this->actingAs($connection->user)->from(route('profile.edit'))
        ->delete(route('gitlab-connection.destroy'))
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    expect(GitlabConnection::query()->count())->toBe(0)
        ->and(storedGitlabIds($task))->toBe([7, 70, 71]);
});

it('removes only the own connection', function () {
    $other = GitlabConnection::factory()->create();

    $this->actingAs(User::factory()->create())->delete(route('gitlab-connection.destroy'))->assertRedirect();

    expect($other->fresh())->not->toBeNull();
});

it('keeps the stored IDs when the project stays the same', function () {
    $connection = GitlabConnection::factory()->create();
    $task = syncedGitlabTask($connection->user);

    $this->actingAs($connection->user)->put(route('gitlab-connection.update'), gitlabForm(['is_enabled' => false]))
        ->assertSessionHasNoErrors();

    expect(storedGitlabIds($task))->toBe([7, 70, 71]);
});

it('forgets the stored IDs when the connection moves to another project', function (array $overrides) {
    $connection = GitlabConnection::factory()->create();
    $task = syncedGitlabTask($connection->user);
    $archived = Task::factory()->for($connection->user)->create();
    DB::table('tasks')->where('id', $archived->id)->update(['gitlab_issue_iid' => 8]);
    $archived->delete();

    $stranger = Task::factory()->create();
    DB::table('tasks')->where('id', $stranger->id)->update(['gitlab_issue_iid' => 9]);
    $strangerSolution = $stranger->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Another answer.']);
    DB::table('solutions')->where('id', $strangerSolution->id)->update(['gitlab_note_id' => 90]);

    $this->actingAs($connection->user)->put(route('gitlab-connection.update'), gitlabForm($overrides))
        ->assertSessionHasNoErrors();

    expect(storedGitlabIds($task))->toBe([null, null, null])
        ->and(Task::withTrashed()->findOrFail($archived->id)->gitlab_issue_iid)->toBeNull()
        ->and($stranger->fresh()->gitlab_issue_iid)->toBe(9)
        ->and($strangerSolution->fresh()->gitlab_note_id)->toBe(90);
})->with([
    'another project' => [['project' => 'team/other']],
    'another GitLab' => [['base_url' => 'https://gitlab.other.example']],
]);

it('removes the connection with its user', function () {
    $connection = GitlabConnection::factory()->create();

    $connection->user->delete();

    expect(GitlabConnection::query()->count())->toBe(0);
});
