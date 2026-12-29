<?php

use App\Enums\CalendarErrorEnum;
use App\Enums\CalendarProviderEnum;
use App\Models\CalendarConnection;
use App\Models\CalendarEvent;
use App\Models\Task;
use App\Models\User;
use App\Services\Calendar\CalDavUrlGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

const GOOGLE_CLIENT_ID = '1234567890-abcdef.apps.googleusercontent.com';
const GOOGLE_CLIENT_SECRET = 'GOCSPX-test_secret-0123456789';
const OUTLOOK_CLIENT_ID = '11112222-3333-4444-5555-666677778888';
const SYNOLOGY_URL = 'https://nas.example.com:5001/caldav/demo/home/';

beforeEach(fn () => Http::preventStrayRequests());

it('sends guests to the login page', function (string $method, string $route) {
    $this->{$method}(route($route, ['provider' => 'google']))->assertRedirect(route('login'));
})->with([
    ['put', 'calendar-connections.update'],
    ['delete', 'calendar-connections.destroy'],
    ['delete', 'calendar-connections.disconnect'],
    ['get', 'calendar-connections.redirect'],
    ['get', 'calendar-connections.callback'],
]);

it('does not know other calendar services', function () {
    $this->actingAs(User::factory()->create())
        ->put('/settings/calendar-connections/yahoo', ['client_id' => GOOGLE_CLIENT_ID, 'client_secret' => GOOGLE_CLIENT_SECRET])
        ->assertNotFound();
});

it('saves the Google credentials encrypted', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->from(route('profile.edit'))
        ->put(route('calendar-connections.update', ['provider' => 'google']), ['client_id' => GOOGLE_CLIENT_ID, 'client_secret' => GOOGLE_CLIENT_SECRET])
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast.type', 'success');

    $connection = $user->findCalendarConnection(CalendarProviderEnum::Google);
    $stored = DB::table('calendar_connections')->where('id', $connection->id)->first();

    expect($connection->client_id)->toBe(GOOGLE_CLIENT_ID)
        ->and($connection->client_secret)->toBe(GOOGLE_CLIENT_SECRET)
        ->and($connection->isConnected())->toBeFalse()
        ->and($stored->client_secret)->not->toContain('GOCSPX')
        ->and($connection->toArray())->not->toHaveKeys(['client_id', 'client_secret', 'refresh_token', 'password', 'username', 'server_url']);
});

it('saves the Outlook credentials with the tenant, "common" without one', function (?string $tenant, string $saved) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('calendar-connections.update', ['provider' => 'outlook']), ['client_id' => OUTLOOK_CLIENT_ID, 'client_secret' => 'abc~DEF.123_secret-value', 'tenant' => $tenant])
        ->assertSessionHasNoErrors();

    expect($user->findCalendarConnection(CalendarProviderEnum::Outlook)->tenant)->toBe($saved);
})->with([[null, 'common'], ['consumers', 'consumers'], ['contoso.onmicrosoft.com', 'contoso.onmicrosoft.com']]);

it('saves the Synology account with an encrypted password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('calendar-connections.update', ['provider' => 'synology']), ['server_url' => SYNOLOGY_URL, 'username' => 'demo', 'password' => 'correct horse battery'])
        ->assertSessionHasNoErrors();

    $connection = $user->findCalendarConnection(CalendarProviderEnum::Synology);

    expect($connection->server_url)->toBe(SYNOLOGY_URL)
        ->and($connection->password)->toBe('correct horse battery')
        ->and($connection->client_id)->toBeNull()
        ->and(DB::table('calendar_connections')->where('id', $connection->id)->value('password'))->not->toContain('correct horse');
});

it('ends the connection when new credentials replace the old ones', function () {
    $connection = CalendarConnection::factory()->connected()->create();

    $this->actingAs($connection->user)
        ->put(route('calendar-connections.update', ['provider' => 'google']), ['client_id' => GOOGLE_CLIENT_ID, 'client_secret' => GOOGLE_CLIENT_SECRET])
        ->assertSessionHasNoErrors();

    expect($connection->refresh()->refresh_token)->toBeNull()
        ->and($connection->isConnected())->toBeFalse()
        ->and(CalendarConnection::query()->count())->toBe(1);
});

it('rejects credentials that are none', function (string $provider, array $input, string $field) {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('calendar-connections.update', ['provider' => $provider]), $input)
        ->assertSessionHasErrors($field);

    expect($user->calendarConnections()->count())->toBe(0);
})->with([
    'google: no client id' => ['google', ['client_secret' => GOOGLE_CLIENT_SECRET], 'client_id'],
    'google: another client id' => ['google', ['client_id' => OUTLOOK_CLIENT_ID, 'client_secret' => GOOGLE_CLIENT_SECRET], 'client_id'],
    'google: a list as client id' => ['google', ['client_id' => [GOOGLE_CLIENT_ID], 'client_secret' => GOOGLE_CLIENT_SECRET], 'client_id'],
    'google: no secret' => ['google', ['client_id' => GOOGLE_CLIENT_ID], 'client_secret'],
    'google: secret with spaces' => ['google', ['client_id' => GOOGLE_CLIENT_ID, 'client_secret' => 'a secret with spaces'], 'client_secret'],
    'google: secret too long' => ['google', ['client_id' => GOOGLE_CLIENT_ID, 'client_secret' => str_repeat('a', 256)], 'client_secret'],
    'outlook: client id is no uuid' => ['outlook', ['client_id' => GOOGLE_CLIENT_ID, 'client_secret' => GOOGLE_CLIENT_SECRET], 'client_id'],
    'outlook: tenant with a path' => ['outlook', ['client_id' => OUTLOOK_CLIENT_ID, 'client_secret' => GOOGLE_CLIENT_SECRET, 'tenant' => 'common/../x'], 'tenant'],
    'synology: no address' => ['synology', ['username' => 'demo', 'password' => 'secret'], 'server_url'],
    'synology: ftp' => ['synology', ['server_url' => 'ftp://nas.example.com/caldav/', 'username' => 'demo', 'password' => 'secret'], 'server_url'],
    'synology: this machine' => ['synology', ['server_url' => 'http://127.0.0.1:5000/caldav/', 'username' => 'demo', 'password' => 'secret'], 'server_url'],
    'synology: credentials in the address' => ['synology', ['server_url' => 'https://demo:secret@nas.example.com/caldav/', 'username' => 'demo', 'password' => 'secret'], 'server_url'],
    'synology: address too long' => ['synology', ['server_url' => 'https://nas.example.com/'.str_repeat('a', 500), 'username' => 'demo', 'password' => 'secret'], 'server_url'],
    'synology: no username' => ['synology', ['server_url' => SYNOLOGY_URL, 'password' => 'secret'], 'username'],
    'synology: no password' => ['synology', ['server_url' => SYNOLOGY_URL, 'username' => 'demo'], 'password'],
]);

it('allows a NAS in the local network but not this machine', function (string $url, bool $isAllowed) {
    expect(app(CalDavUrlGuard::class)->isAllowed($url))->toBe($isAllowed);
})->with([
    ['https://nas.example.com:5001/caldav/demo/home/', true],
    ['http://192.168.1.20:5000/caldav/demo/home/', true],
    ['http://diskstation.local:5000/caldav/demo/home/', true],
    ['http://localhost:5000/caldav/', false],
    ['http://LOCALHOST/caldav/', false],
    ['http://127.0.0.1/caldav/', false],
    ['http://[::1]/caldav/', false],
    ['http://169.254.169.254/latest/meta-data/', false],
    ['http://0.0.0.0/', false],
    ['file:///etc/passwd', false],
    ['gopher://nas.example.com/', false],
    ['https://user:pass@nas.example.com/', false],
    ['not a url', false],
]);

it('tells the profile page the state of each calendar, never a secret', function () {
    $user = User::factory()->create();
    CalendarConnection::factory()->for($user)->connected()->create();
    CalendarConnection::factory()->for($user)->synology()->create();
    // The page itself is rendered in the browser; no server-side rendering in tests.
    Http::fake(['*/__inertia_ssr' => Http::response(null, 404)]);

    $response = $this->actingAs($user)->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->has('calendarConnections', 3)
            ->where('calendarConnections.0.provider', 'google')
            ->where('calendarConnections.0.has_credentials', true)
            ->where('calendarConnections.0.is_connected', true)
            ->where('calendarConnections.0.redirect_uri', url('/calendar-connections/google/callback'))
            ->where('calendarConnections.1.provider', 'outlook')
            ->where('calendarConnections.1.has_credentials', false)
            ->where('calendarConnections.1.redirect_uri', url('/calendar-connections/outlook/callback'))
            ->where('calendarConnections.2.provider', 'synology')
            ->where('calendarConnections.2.has_credentials', true)
            ->where('calendarConnections.2.is_connected', false)
            ->where('calendarConnections.2.redirect_uri', null)
            ->where('calendarConnections.0', fn ($connection) => collect($connection)->keys()->sort()->values()->all()
                === ['connected_at', 'has_credentials', 'is_connected', 'last_error', 'last_error_label', 'provider', 'redirect_uri']));

    expect($response->getContent())
        ->not->toContain('test-google-client-secret')
        ->not->toContain('test-refresh-token')
        ->not->toContain('test-synology-password')
        ->not->toContain('googleusercontent.com')
        ->not->toContain('nas.example.com');
});

it('explains why a calendar stopped working in the language of the page', function () {
    $connection = CalendarConnection::factory()->create(['last_error' => CalendarErrorEnum::CredentialsRejected]);
    Http::fake(['*/__inertia_ssr' => Http::response(null, 404)]);

    $this->actingAs($connection->user)->get('/de/settings/profile')
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->where('calendarConnections.0.last_error', 'credentials_rejected')
            ->where('calendarConnections.0.last_error_label', 'Der Kalender hat die gespeicherten Zugangsdaten abgelehnt. Prüfe sie und verbinde ihn erneut.'));
});

it('disconnects: tokens and event records go, the credentials stay', function () {
    $connection = CalendarConnection::factory()->connected()->create();
    $task = Task::factory()->for($connection->user)->create();
    CalendarEvent::query()->create(['task_id' => $task->id, 'calendar_connection_id' => $connection->id, 'external_id' => 'event-1']);

    $this->actingAs($connection->user)
        ->delete(route('calendar-connections.disconnect', ['provider' => 'google']))
        ->assertRedirect()
        ->assertInertiaFlash('toast.type', 'success');

    expect($connection->refresh()->refresh_token)->toBeNull()
        ->and($connection->connected_at)->toBeNull()
        ->and($connection->client_secret)->toBe('test-google-client-secret')
        ->and(CalendarEvent::query()->count())->toBe(0);

    Http::assertNothingSent();
});

it('removes the credentials altogether', function () {
    $connection = CalendarConnection::factory()->connected()->create();

    $this->actingAs($connection->user)
        ->delete(route('calendar-connections.destroy', ['provider' => 'google']))
        ->assertRedirect();

    expect(CalendarConnection::query()->count())->toBe(0);
});

it('never touches the connection of someone else', function () {
    $connection = CalendarConnection::factory()->connected()->create();
    $stranger = User::factory()->create();

    $this->actingAs($stranger)->delete(route('calendar-connections.destroy', ['provider' => 'google']))->assertNotFound();
    $this->actingAs($stranger)->delete(route('calendar-connections.disconnect', ['provider' => 'google']))->assertNotFound();
    $this->actingAs($stranger)->get(route('calendar-connections.redirect', ['provider' => 'google']))->assertNotFound();

    expect($connection->refresh()->isConnected())->toBeTrue()
        ->and($stranger->can('update', $connection))->toBeFalse()
        ->and($stranger->can('delete', $connection))->toBeFalse()
        ->and($connection->user->can('update', $connection))->toBeTrue();
});

it('deletes the connections with the user', function () {
    $connection = CalendarConnection::factory()->connected()->create();

    $connection->user->delete();

    expect(CalendarConnection::query()->count())->toBe(0);
});
