<?php

use App\Enums\CalendarErrorEnum;
use App\Jobs\SyncTaskToCalendarJob;
use App\Models\CalendarConnection;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    Http::preventStrayRequests();
    Queue::fake();
});

it('sends guests to the login page', function () {
    $this->post(route('calendar-connections.test', ['provider' => 'synology']))->assertRedirect(route('login'));
});

it('has a connection test for Synology only', function () {
    $connection = CalendarConnection::factory()->create();

    // No route takes the POST; only the catch-all for pages (GET) matches the path.
    $this->actingAs($connection->user)->post('/settings/calendar-connections/google/test')->assertMethodNotAllowed();
    $this->actingAs(User::factory()->create())->post(route('calendar-connections.test', ['provider' => 'synology']))->assertNotFound();
});

it('connects when the calendar answers the saved account', function () {
    Http::fake(['nas.example.com:5001/*' => Http::response('<d:multistatus xmlns:d="DAV:"/>', 207)]);
    $connection = CalendarConnection::factory()->synology()->create();
    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();

    $this->actingAs($connection->user)->from(route('profile.edit'))
        ->post(route('calendar-connections.test', ['provider' => 'synology']))
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://nas.example.com:5001/caldav/demo/home/'
        && $request->method() === 'PROPFIND'
        && $request->hasHeader('Depth', '0')
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('demo:test-synology-password')));

    expect($connection->refresh()->isConnected())->toBeTrue()
        ->and($connection->last_error)->toBeNull();

    Queue::assertPushed(fn (SyncTaskToCalendarJob $job) => $job->task->is($task) && $job->calendar->is($connection));
});

it('shows the error when the login is refused', function () {
    Http::fake(['nas.example.com:5001/*' => Http::response(null, 401)]);
    $connection = CalendarConnection::factory()->synology()->create();

    $this->actingAs($connection->user)
        ->post(route('calendar-connections.test', ['provider' => 'synology']))
        ->assertInertiaFlash('toast.type', 'error');

    expect($connection->refresh()->isConnected())->toBeFalse()
        ->and($connection->last_error)->toBe(CalendarErrorEnum::CredentialsRejected);

    Queue::assertNothingPushed();
});

it('shows the error when the address is no calendar or does not answer', function (mixed $answer) {
    Http::fake(['nas.example.com:5001/*' => $answer]);
    $connection = CalendarConnection::factory()->synology()->create();

    $this->actingAs($connection->user)
        ->post(route('calendar-connections.test', ['provider' => 'synology']))
        ->assertInertiaFlash('toast.type', 'error');

    expect($connection->refresh()->isConnected())->toBeFalse()
        ->and($connection->last_error)->toBe(CalendarErrorEnum::Unreachable);
})->with([
    'not found' => [fn () => Http::response(null, 404)],
    'a redirect' => [fn () => Http::response(null, 301, ['Location' => 'https://elsewhere.example.com/'])],
    'server error' => [fn () => Http::response(null, 500)],
    'no answer' => [fn () => fn () => throw new ConnectionException('Connection timed out')],
]);

it('refuses to call an address that was saved before the guard knew it', function () {
    $connection = CalendarConnection::factory()->synology()->create(['server_url' => 'http://127.0.0.1:5000/caldav/']);

    $this->actingAs($connection->user)
        ->post(route('calendar-connections.test', ['provider' => 'synology']))
        ->assertInertiaFlash('toast.type', 'error');

    Http::assertNothingSent();
});
