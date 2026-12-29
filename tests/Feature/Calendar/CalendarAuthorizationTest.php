<?php

use App\Enums\CalendarErrorEnum;
use App\Jobs\SyncTaskToCalendarJob;
use App\Models\CalendarConnection;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(fn () => Http::preventStrayRequests());

/**
 * Open the redirect route and return the state it put into the session.
 */
function startAuthorization(CalendarConnection $connection): string
{
    test()->actingAs($connection->user)->get(route('calendar-connections.redirect', ['provider' => $connection->provider->value]));

    return session('calendar_oauth_state.'.$connection->provider->value);
}

it('sends the user to the consent page of Google', function () {
    $connection = CalendarConnection::factory()->create();

    $response = $this->actingAs($connection->user)->get(route('calendar-connections.redirect', ['provider' => 'google']));

    $state = session('calendar_oauth_state.google');
    parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

    expect($response->headers->get('Location'))->toStartWith('https://accounts.google.com/o/oauth2/v2/auth?')
        ->and($state)->toBeString()->toHaveLength(40)
        ->and($query)->toBe([
            'client_id' => '1234567890-test.apps.googleusercontent.com',
            'redirect_uri' => url('/calendar-connections/google/callback'),
            'response_type' => 'code',
            'scope' => 'https://www.googleapis.com/auth/calendar.events',
            'state' => $state,
            'access_type' => 'offline',
            'prompt' => 'consent',
        ])
        ->and($response->headers->get('Location'))->not->toContain('test-google-client-secret');
});

it('sends the user to the consent page of Microsoft, in the saved tenant', function () {
    $connection = CalendarConnection::factory()->outlook()->create(['tenant' => 'consumers']);

    $response = $this->actingAs($connection->user)->get(route('calendar-connections.redirect', ['provider' => 'outlook']));

    parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);

    expect($response->headers->get('Location'))->toStartWith('https://login.microsoftonline.com/consumers/oauth2/v2.0/authorize?')
        ->and($query['scope'])->toBe('offline_access Calendars.ReadWrite')
        ->and($query['redirect_uri'])->toBe(url('/calendar-connections/outlook/callback'))
        ->and($query['response_mode'])->toBe('query')
        ->and($query['state'])->toBe(session('calendar_oauth_state.outlook'));
});

it('has no consent page for Synology or without saved credentials', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/calendar-connections/synology/redirect')->assertNotFound();
    $this->actingAs($user)->get('/calendar-connections/google/redirect')->assertNotFound();
});

it('trades the code for a refresh token and queues the first sync', function () {
    Queue::fake();
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-1', 'expires_in' => 3599, 'refresh_token' => 'refresh-1', 'token_type' => 'Bearer'])]);
    $connection = CalendarConnection::factory()->create();
    $due = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();
    Task::factory()->for($connection->user)->create();
    Task::factory()->dueOn(CarbonImmutable::parse('2027-03-15'))->create();
    $state = startAuthorization($connection);

    $this->get(route('calendar-connections.callback', ['provider' => 'google', 'code' => 'the-code', 'state' => $state]))
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://oauth2.googleapis.com/token'
        && $request->isForm()
        && $request->data() === [
            'client_id' => '1234567890-test.apps.googleusercontent.com',
            'client_secret' => 'test-google-client-secret',
            'grant_type' => 'authorization_code',
            'code' => 'the-code',
            'redirect_uri' => url('/calendar-connections/google/callback'),
        ]);

    expect($connection->refresh()->refresh_token)->toBe('refresh-1')
        ->and($connection->isConnected())->toBeTrue()
        ->and(session()->has('calendar_oauth_state.google'))->toBeFalse();

    Queue::assertPushed(SyncTaskToCalendarJob::class, 1);
    Queue::assertPushed(fn (SyncTaskToCalendarJob $job) => $job->task->is($due) && $job->calendar->is($connection));
});

it('exchanges the code at the tenant of the Microsoft connection', function () {
    Queue::fake();
    Http::fake(['login.microsoftonline.com/common/oauth2/v2.0/token' => Http::response(['access_token' => 'access-1', 'expires_in' => 3599, 'refresh_token' => 'refresh-1'])]);
    $connection = CalendarConnection::factory()->outlook()->create();
    $state = startAuthorization($connection);

    $this->get(route('calendar-connections.callback', ['provider' => 'outlook', 'code' => 'the-code', 'state' => $state]))
        ->assertInertiaFlash('toast.type', 'success');

    expect($connection->refresh()->refresh_token)->toBe('refresh-1');
});

it('refuses a callback whose state it did not hand out', function (?string $state) {
    $connection = CalendarConnection::factory()->create();
    startAuthorization($connection);

    $this->get(route('calendar-connections.callback', ['provider' => 'google', 'code' => 'the-code', 'state' => $state]))
        ->assertRedirect(route('profile.edit'));

    expect($connection->refresh()->isConnected())->toBeFalse();
    Http::assertNothingSent();
})->with(['another state' => [str_repeat('a', 40)], 'no state' => [null], 'a short state' => ['abc']]);

it('accepts a state only once', function () {
    Queue::fake();
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-1', 'expires_in' => 3599, 'refresh_token' => 'refresh-1'])]);
    $connection = CalendarConnection::factory()->create();
    $state = startAuthorization($connection);
    $callback = route('calendar-connections.callback', ['provider' => 'google', 'code' => 'the-code', 'state' => $state]);

    $this->get($callback)->assertInertiaFlash('toast.type', 'success');
    $this->get($callback)->assertInertiaFlash('toast.type', 'error');

    Http::assertSentCount(1);
});

it('does not connect when the user declined', function () {
    $connection = CalendarConnection::factory()->create();
    $state = startAuthorization($connection);

    $this->get(route('calendar-connections.callback', ['provider' => 'google', 'error' => 'access_denied', 'state' => $state]))
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'error');

    expect($connection->refresh()->isConnected())->toBeFalse();
    Http::assertNothingSent();
});

it('does not connect when the provider rejects the exchange', function (array $answer, int $status) {
    Http::fake(['oauth2.googleapis.com/token' => Http::response($answer, $status)]);
    $connection = CalendarConnection::factory()->create();
    $state = startAuthorization($connection);

    $this->get(route('calendar-connections.callback', ['provider' => 'google', 'code' => 'the-code', 'state' => $state]))
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'error');

    expect($connection->refresh()->isConnected())->toBeFalse()
        ->and($connection->refresh_token)->toBeNull()
        ->and($connection->last_error)->not->toBe(CalendarErrorEnum::SyncFailed);
})->with([
    'wrong secret' => [['error' => 'invalid_client'], 401],
    'used code' => [['error' => 'invalid_grant'], 400],
    'no refresh token' => [['access_token' => 'access-1', 'expires_in' => 3599], 200],
    'server error' => [[], 500],
]);
