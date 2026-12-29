<?php

use App\Actions\Calendar\FlagCalendarConnectionAction;
use App\Actions\Calendar\SyncTaskToCalendarAction;
use App\Contracts\CalendarClientFactoryInterface;
use App\Enums\CalendarErrorEnum;
use App\Exceptions\CalendarSyncFailedException;
use App\Jobs\RemoveCalendarEventJob;
use App\Jobs\SyncTaskToCalendarJob;
use App\Models\CalendarConnection;
use App\Models\CalendarEvent;
use App\Models\Task;
use App\Models\TaskTranslation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

const GOOGLE_EVENTS = 'https://www.googleapis.com/calendar/v3/calendars/primary/events';
const GRAPH_EVENTS = 'https://graph.microsoft.com/v1.0/me/events';
const SYNOLOGY_COLLECTION = 'https://nas.example.com:5001/caldav/demo/home/';

beforeEach(fn () => Http::preventStrayRequests());

/**
 * Run the sync job by hand, as a queue worker would.
 */
function syncTask(Task $task, CalendarConnection $connection): void
{
    (new SyncTaskToCalendarJob($task, $connection))->handle(app(SyncTaskToCalendarAction::class), app(FlagCalendarConnectionAction::class));
}

/**
 * A task due on 2027-03-15 whose saving queued no calendar sync. Without
 * model events the title and text are saved by hand.
 *
 * @param  array<string, mixed>  $attributes
 */
function unsyncedTask(CalendarConnection $connection, array $attributes = []): Task
{
    $task = Task::withoutEvents(fn () => Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create($attributes));
    $task->translations->each(fn (TaskTranslation $translation) => $translation->forceFill(['task_id' => $task->id])->save());

    return $task;
}

/**
 * A task that is already in the calendar under the given event ID.
 */
function syncedTask(CalendarConnection $connection, string $externalId, array $attributes = []): Task
{
    $task = unsyncedTask($connection, $attributes);
    CalendarEvent::query()->create(['task_id' => $task->id, 'calendar_connection_id' => $connection->id, 'external_id' => $externalId]);

    return $task;
}

function fakeGoogleToken(): array
{
    return ['oauth2.googleapis.com/token' => Http::response(['access_token' => 'access-1', 'expires_in' => 3599, 'token_type' => 'Bearer'])];
}

it('creates an all-day Google event when a task with a due date is saved', function () {
    Http::fake([...fakeGoogleToken(), GOOGLE_EVENTS => Http::response(['id' => 'google-event-1'])]);
    $connection = CalendarConnection::factory()->connected()->create();

    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create(['title' => 'Call the dentist', 'content' => 'Morning slot']);

    Http::assertSent(fn (Request $request) => $request->url() === 'https://oauth2.googleapis.com/token'
        && $request->data() === [
            'client_id' => '1234567890-test.apps.googleusercontent.com',
            'client_secret' => 'test-google-client-secret',
            'grant_type' => 'refresh_token',
            'refresh_token' => 'test-refresh-token',
        ]);
    Http::assertSent(fn (Request $request) => $request->url() === GOOGLE_EVENTS
        && $request->method() === 'POST'
        && $request->hasHeader('Authorization', 'Bearer access-1')
        && $request->data() === [
            'summary' => 'Call the dentist',
            'description' => 'Morning slot',
            'start' => ['date' => '2027-03-15'],
            'end' => ['date' => '2027-03-16'],
            'transparency' => 'transparent',
        ]);

    expect($task->calendarEvents()->sole()->external_id)->toBe('google-event-1');
});

it('updates the Google event afterwards and reuses the access token', function () {
    Http::fake([...fakeGoogleToken(), GOOGLE_EVENTS => Http::response(['id' => 'google-event-1']), GOOGLE_EVENTS.'/google-event-1' => Http::response(['id' => 'google-event-1'])]);
    $connection = CalendarConnection::factory()->connected()->create();
    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create(['title' => 'Call the dentist']);

    $task->update(['completed_at' => now(), 'due_date' => '2027-03-20']);

    Http::assertSent(fn (Request $request) => $request->url() === GOOGLE_EVENTS.'/google-event-1'
        && $request->method() === 'PATCH'
        && $request['summary'] === '✓ Call the dentist'
        && $request['start'] === ['date' => '2027-03-20']
        && $request['end'] === ['date' => '2027-03-21']);
    Http::assertSentCount(3);

    expect(CalendarEvent::query()->count())->toBe(1);
});

it('removes the Google event when the task loses its due date', function () {
    Http::fake([...fakeGoogleToken(), GOOGLE_EVENTS.'/google-event-1' => Http::response(null, 204)]);
    $connection = CalendarConnection::factory()->connected()->create();
    $task = syncedTask($connection, 'google-event-1');

    $task->update(['due_date' => null]);

    Http::assertSent(fn (Request $request) => $request->url() === GOOGLE_EVENTS.'/google-event-1' && $request->method() === 'DELETE');
    expect(CalendarEvent::query()->count())->toBe(0);
});

it('removes the Google event when the task is deleted', function () {
    Http::fake([...fakeGoogleToken(), GOOGLE_EVENTS.'/google-event-1' => Http::response(null, 204)]);
    $connection = CalendarConnection::factory()->connected()->create();
    $task = syncedTask($connection, 'google-event-1');

    // Deleting by hand removes the row; a plain delete() would only archive it.
    $task->forceDelete();

    Http::assertSent(fn (Request $request) => $request->url() === GOOGLE_EVENTS.'/google-event-1' && $request->method() === 'DELETE');
    expect(CalendarEvent::query()->count())->toBe(0);
});

it('counts an event that is already gone as removed', function (int $status) {
    Http::fake([...fakeGoogleToken(), GOOGLE_EVENTS.'/google-event-1' => Http::response(null, $status)]);
    $connection = CalendarConnection::factory()->connected()->create();
    $task = syncedTask($connection, 'google-event-1');

    $task->update(['due_date' => null]);

    expect(CalendarEvent::query()->count())->toBe(0)
        ->and($connection->refresh()->last_error)->toBeNull();
})->with([404, 410]);

it('creates the event again when it was deleted in the calendar', function () {
    Http::fake([...fakeGoogleToken(), GOOGLE_EVENTS.'/google-event-1' => Http::response(null, 404), GOOGLE_EVENTS => Http::response(['id' => 'google-event-2'])]);
    $connection = CalendarConnection::factory()->connected()->create();
    $task = syncedTask($connection, 'google-event-1');

    $task->update(['title' => 'A new title']);

    expect($task->calendarEvents()->sole()->external_id)->toBe('google-event-2');
});

it('creates an all-day Outlook event from midnight to midnight', function () {
    Http::fake([
        'login.microsoftonline.com/common/oauth2/v2.0/token' => Http::response(['access_token' => 'access-1', 'expires_in' => 3599, 'refresh_token' => 'test-refresh-token']),
        GRAPH_EVENTS => Http::response(['id' => 'graph-event-1'], 201),
    ]);
    $connection = CalendarConnection::factory()->outlook()->connected()->create();

    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-12-31'))->important()->create(['title' => 'Tax return', 'content' => 'All receipts']);

    Http::assertSent(fn (Request $request) => $request->url() === GRAPH_EVENTS
        && $request->method() === 'POST'
        && $request->hasHeader('Authorization', 'Bearer access-1')
        && $request->hasHeader('Prefer', 'IdType="ImmutableId"')
        && $request->data() === [
            'subject' => 'Tax return',
            'body' => ['contentType' => 'text', 'content' => 'All receipts'],
            'isAllDay' => true,
            'start' => ['dateTime' => '2027-12-31T00:00:00', 'timeZone' => 'UTC'],
            'end' => ['dateTime' => '2028-01-01T00:00:00', 'timeZone' => 'UTC'],
            'importance' => 'high',
            'showAs' => 'free',
        ]);

    expect($task->calendarEvents()->sole()->external_id)->toBe('graph-event-1');
});

it('updates and deletes the Outlook event', function () {
    Http::fake([
        'login.microsoftonline.com/*' => Http::response(['access_token' => 'access-1', 'expires_in' => 3599]),
        GRAPH_EVENTS.'/graph-event-1' => Http::sequence()->push(['id' => 'graph-event-1'])->push(null, 204),
    ]);
    $connection = CalendarConnection::factory()->outlook()->connected()->create();
    $task = syncedTask($connection, 'graph-event-1');

    $task->update(['completed_at' => now()]);
    $task->delete();

    Http::assertSent(fn (Request $request) => $request->method() === 'PATCH' && str_starts_with($request['subject'], '✓ '));
    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && $request->url() === GRAPH_EVENTS.'/graph-event-1');
});

it('keeps the new refresh token Microsoft hands out on a refresh', function () {
    Http::fake([
        'login.microsoftonline.com/contoso.onmicrosoft.com/oauth2/v2.0/token' => Http::response(['access_token' => 'access-1', 'expires_in' => 3599, 'refresh_token' => 'rotated-refresh-token']),
        GRAPH_EVENTS => Http::response(['id' => 'graph-event-1'], 201),
    ]);
    $connection = CalendarConnection::factory()->outlook()->connected()->create(['tenant' => 'contoso.onmicrosoft.com']);

    Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();

    expect($connection->refresh()->refresh_token)->toBe('rotated-refresh-token');
});

it('does not keep the access token readable in the cache', function () {
    Http::fake([...fakeGoogleToken(), GOOGLE_EVENTS => Http::response(['id' => 'google-event-1'])]);
    $connection = CalendarConnection::factory()->connected()->create();

    Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();

    expect(Cache::get("calendar-access-token:{$connection->id}"))->toBeString()->not->toContain('access-1');
});

it('asks to reconnect when the consent was revoked', function () {
    Http::fake(['oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant', 'error_description' => 'Token has been expired or revoked.'], 400)]);
    $connection = CalendarConnection::factory()->connected()->create();

    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();

    expect($connection->refresh()->last_error)->toBe(CalendarErrorEnum::AccessRevoked)
        ->and($connection->refresh_token)->toBeNull()
        ->and($connection->isConnected())->toBeFalse()
        ->and($connection->client_secret)->toBe('test-google-client-secret');

    // Nothing is tried again until the user has reconnected.
    $task->update(['title' => 'Changed']);
    Http::assertSentCount(1);
});

it('asks to reconnect when the client secret is no longer accepted', function () {
    Http::fake(['login.microsoftonline.com/*' => Http::response(['error' => 'invalid_client'], 401)]);
    $connection = CalendarConnection::factory()->outlook()->connected()->create();

    Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();

    expect($connection->refresh()->last_error)->toBe(CalendarErrorEnum::CredentialsRejected)
        ->and($connection->isConnected())->toBeFalse();
});

it('lets the queue try again after a rate limit or a server error', function (int $status) {
    Http::fake([...fakeGoogleToken(), GOOGLE_EVENTS => Http::response(null, $status)]);
    $connection = CalendarConnection::factory()->connected()->create();
    $task = unsyncedTask($connection);

    expect(fn () => syncTask($task, $connection))->toThrow(CalendarSyncFailedException::class)
        ->and($connection->refresh()->isConnected())->toBeTrue()
        ->and($connection->last_error)->toBeNull();
})->with([429, 500, 503]);

it('tries several times with a growing pause', function () {
    $job = new SyncTaskToCalendarJob(new Task, new CalendarConnection);

    expect($job->tries)->toBe(5)
        ->and($job->backoff())->toBe([30, 120, 600, 1800])
        ->and($job->deleteWhenMissingModels)->toBeTrue();
});

it('fetches a new access token after the calendar refused the old one', function () {
    Http::fake([
        'oauth2.googleapis.com/token' => Http::sequence()
            ->push(['access_token' => 'access-1', 'expires_in' => 3599])
            ->push(['access_token' => 'access-2', 'expires_in' => 3599]),
        GOOGLE_EVENTS => Http::sequence()->push(null, 401)->push(['id' => 'google-event-1']),
    ]);
    $connection = CalendarConnection::factory()->connected()->create();
    $task = unsyncedTask($connection);

    expect(fn () => syncTask($task, $connection))->toThrow(CalendarSyncFailedException::class);
    syncTask($task, $connection);

    Http::assertSent(fn (Request $request) => $request->hasHeader('Authorization', 'Bearer access-2'));
    expect($task->calendarEvents()->sole()->external_id)->toBe('google-event-1');
});

it('notes a sync that failed for good and clears the note on the next success', function () {
    Http::fake([...fakeGoogleToken(), GOOGLE_EVENTS => Http::response(['id' => 'google-event-1'])]);
    $connection = CalendarConnection::factory()->connected()->create();
    $task = unsyncedTask($connection);

    (new SyncTaskToCalendarJob($task, $connection))->failed(null);

    expect($connection->refresh()->last_error)->toBe(CalendarErrorEnum::SyncFailed)
        ->and($connection->isConnected())->toBeTrue();

    syncTask($task, $connection);

    expect($connection->refresh()->last_error)->toBeNull();
});

it('writes a Synology event as an .ics file over CalDAV', function () {
    Http::fake([SYNOLOGY_COLLECTION.'*' => Http::response(null, 201)]);
    $connection = CalendarConnection::factory()->synology()->connected()->create();

    $task = Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create(['title' => 'Call the dentist']);

    Http::assertSent(fn (Request $request) => $request->url() === SYNOLOGY_COLLECTION."task-{$task->id}.ics"
        && $request->method() === 'PUT'
        && $request->hasHeader('Content-Type', 'text/calendar; charset=utf-8')
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('demo:test-synology-password'))
        && str_starts_with($request->body(), "BEGIN:VCALENDAR\r\n")
        && substr_count($request->body(), 'BEGIN:VEVENT') === 1
        && str_contains($request->body(), "UID:task-{$task->id}@")
        && str_contains($request->body(), 'DTSTART;VALUE=DATE:20270315')
        && str_contains($request->body(), 'SUMMARY:Call the dentist'));

    expect($task->calendarEvents()->sole()->external_id)->toBe("task-{$task->id}.ics");
});

it('overwrites the Synology file on a change and deletes it with the task', function () {
    Http::fake([SYNOLOGY_COLLECTION.'*' => Http::sequence()->push(null, 204)->push(null, 204)]);
    $connection = CalendarConnection::factory()->synology()->connected()->create();
    $task = syncedTask($connection, 'task-77.ics');

    $task->update(['completed_at' => now()]);
    $task->delete();

    Http::assertSent(fn (Request $request) => $request->method() === 'PUT' && $request->url() === SYNOLOGY_COLLECTION.'task-77.ics' && str_contains($request->body(), 'SUMMARY:✓ '));
    Http::assertSent(fn (Request $request) => $request->method() === 'DELETE' && $request->url() === SYNOLOGY_COLLECTION.'task-77.ics');
});

it('counts a Synology file that is already gone as deleted', function () {
    Http::fake([SYNOLOGY_COLLECTION.'*' => Http::response(null, 404)]);
    $connection = CalendarConnection::factory()->synology()->connected()->create();
    $task = syncedTask($connection, 'task-77.ics');

    $task->update(['due_date' => null]);

    expect(CalendarEvent::query()->count())->toBe(0)
        ->and($connection->refresh()->isConnected())->toBeTrue();
});

it('asks to connect Synology again when the login is refused', function () {
    Http::fake([SYNOLOGY_COLLECTION.'*' => Http::response(null, 401)]);
    $connection = CalendarConnection::factory()->synology()->connected()->create();

    Task::factory()->for($connection->user)->dueOn(CarbonImmutable::parse('2027-03-15'))->create();

    expect($connection->refresh()->last_error)->toBe(CalendarErrorEnum::CredentialsRejected)
        ->and($connection->isConnected())->toBeFalse()
        ->and($connection->password)->toBe('test-synology-password');
});

it('does not follow a redirect of the Synology server', function () {
    Http::fake([SYNOLOGY_COLLECTION.'*' => Http::response(null, 302, ['Location' => 'http://127.0.0.1/internal'])]);
    $connection = CalendarConnection::factory()->synology()->connected()->create();
    $task = unsyncedTask($connection);

    $job = (new SyncTaskToCalendarJob($task, $connection))->withFakeQueueInteractions();
    $job->handle(app(SyncTaskToCalendarAction::class), app(FlagCalendarConnectionAction::class));

    $job->assertFailed();
    Http::assertSentCount(1);
    expect(CalendarEvent::query()->count())->toBe(0);
});

it('never syncs a task into the calendar of someone else', function () {
    $connection = CalendarConnection::factory()->connected()->create();
    $task = Task::factory()->dueOn(CarbonImmutable::parse('2027-03-15'))->create();

    syncTask($task, $connection);

    Http::assertNothingSent();
});

it('skips the removal when the calendar was disconnected in the meantime', function () {
    $connection = CalendarConnection::factory()->create();

    (new RemoveCalendarEventJob($connection, 'google-event-1'))->handle(app(CalendarClientFactoryInterface::class), app(FlagCalendarConnectionAction::class));

    Http::assertNothingSent();
});
