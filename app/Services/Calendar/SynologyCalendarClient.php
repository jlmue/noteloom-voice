<?php

namespace App\Services\Calendar;

use App\Contracts\CalendarClientInterface;
use App\Data\CalendarEventData;
use App\Exceptions\CalendarAccessLostException;
use App\Exceptions\CalendarSyncFailedException;
use App\Models\CalendarConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Events in a Synology Calendar, written over CalDAV (RFC 4791): every event
 * is one .ics file in the calendar's collection. The file name is the ID.
 */
class SynologyCalendarClient implements CalendarClientInterface
{
    private const string PROPFIND_BODY = '<?xml version="1.0" encoding="utf-8"?><d:propfind xmlns:d="DAV:"><d:prop><d:resourcetype/></d:prop></d:propfind>';

    public function __construct(
        private readonly IcsCalendarWriter $writer,
        private readonly CalDavUrlGuard $guard,
    ) {}

    /**
     * Asks the server for the collection itself. A calendar answers 207.
     *
     * @throws CalendarAccessLostException
     * @throws CalendarSyncFailedException
     */
    public function testConnection(CalendarConnection $connection): void
    {
        $this->send($connection, 'PROPFIND', '', [
            'headers' => ['Depth' => '0', 'Content-Type' => 'application/xml; charset=utf-8'],
            'body' => self::PROPFIND_BODY,
        ]);
    }

    public function createEvent(CalendarConnection $connection, CalendarEventData $event): string
    {
        $resource = "task-{$event->taskId}.ics";

        $this->updateEvent($connection, $resource, $event);

        return $resource;
    }

    /**
     * PUT replaces the file, or creates it when it was deleted in the calendar.
     */
    public function updateEvent(CalendarConnection $connection, string $externalId, CalendarEventData $event): void
    {
        $this->send($connection, 'PUT', $externalId, [
            'headers' => ['Content-Type' => 'text/calendar; charset=utf-8'],
            'body' => $this->writer->writeCalendar([$event], config()->string('app.name')),
        ]);
    }

    public function deleteEvent(CalendarConnection $connection, string $externalId): void
    {
        $this->send($connection, 'DELETE', $externalId, [], isMissingFine: true);
    }

    /**
     * Redirects are not followed: a server must not send this application on
     * to an address the guard never saw.
     *
     * @param  array<string, mixed>  $options
     */
    private function send(CalendarConnection $connection, string $method, string $resource, array $options, bool $isMissingFine = false): void
    {
        $url = rtrim((string) $connection->server_url, '/').'/'.rawurlencode($resource);

        if (! $this->guard->isAllowed($url)) {
            throw CalendarSyncFailedException::becauseAddressIsNotAllowed();
        }

        try {
            $response = Http::withBasicAuth((string) $connection->username, (string) $connection->password)
                ->withoutRedirecting()
                ->timeout(config()->integer('calendar.timeout_seconds'))
                ->send($method, $url, $options);
        } catch (ConnectionException) {
            throw CalendarSyncFailedException::becauseServerDidNotAnswer();
        }

        $this->ensureSuccessful($response, $isMissingFine);
    }

    private function ensureSuccessful(Response $response, bool $isMissingFine): void
    {
        if ($response->successful() || ($isMissingFine && $response->status() === 404)) {
            return;
        }

        // CalDAV has no tokens to refresh: a refused login stays refused.
        if (in_array($response->status(), [401, 403], true)) {
            throw CalendarAccessLostException::becauseCredentialsWereRejected();
        }

        throw CalendarSyncFailedException::becauseOfStatus($response->status());
    }
}
