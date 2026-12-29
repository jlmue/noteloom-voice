<?php

namespace App\Services\Calendar;

use App\Contracts\CalendarClientInterface;
use App\Data\CalendarEventData;
use App\Exceptions\CalendarEventMissingException;
use App\Exceptions\CalendarSyncFailedException;
use App\Models\CalendarConnection;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * What the calendar APIs of Google and Microsoft have in common: a bearer
 * token, POST to create, PATCH to change, DELETE to remove, JSON both ways.
 */
abstract class OAuthCalendarClient implements CalendarClientInterface
{
    public function __construct(private readonly CalendarOAuthService $oauth) {}

    /**
     * The address of the collection new events are posted to.
     */
    abstract protected function eventsUrl(): string;

    /**
     * The event as this provider's API expects it.
     *
     * @return array<string, mixed>
     */
    abstract protected function toPayload(CalendarEventData $event): array;

    /**
     * @return array<string, string>
     */
    protected function headers(): array
    {
        return [];
    }

    public function createEvent(CalendarConnection $connection, CalendarEventData $event): string
    {
        $response = $this->send($connection, fn (PendingRequest $request): Response => $request
            ->post($this->eventsUrl(), $this->toPayload($event)));

        $id = $this->ensureSuccessful($connection, $response)->json('id');

        if (! is_string($id) || $id === '') {
            throw CalendarSyncFailedException::becauseAnswerWasIncomplete();
        }

        return $id;
    }

    public function updateEvent(CalendarConnection $connection, string $externalId, CalendarEventData $event): void
    {
        $response = $this->send($connection, fn (PendingRequest $request): Response => $request
            ->patch($this->eventUrl($externalId), $this->toPayload($event)));

        if ($this->isGone($response)) {
            throw CalendarEventMissingException::becauseProviderDoesNotKnowIt();
        }

        $this->ensureSuccessful($connection, $response);
    }

    public function deleteEvent(CalendarConnection $connection, string $externalId): void
    {
        $response = $this->send($connection, fn (PendingRequest $request): Response => $request
            ->delete($this->eventUrl($externalId)));

        if (! $this->isGone($response)) {
            $this->ensureSuccessful($connection, $response);
        }
    }

    /**
     * @param  Closure(PendingRequest): Response  $send
     */
    private function send(CalendarConnection $connection, Closure $send): Response
    {
        $request = Http::withToken($this->oauth->fetchAccessToken($connection))
            ->withHeaders($this->headers())
            ->acceptJson()
            ->asJson()
            ->timeout(config()->integer('calendar.timeout_seconds'));

        try {
            return $send($request);
        } catch (ConnectionException) {
            throw CalendarSyncFailedException::becauseServerDidNotAnswer();
        }
    }

    /**
     * After a 401 the cached access token is dropped: the next attempt fetches
     * a new one, and learns there whether the consent itself is gone.
     */
    private function ensureSuccessful(CalendarConnection $connection, Response $response): Response
    {
        if ($response->successful()) {
            return $response;
        }

        if ($response->status() === 401) {
            $this->oauth->forgetAccessToken($connection);
        }

        throw CalendarSyncFailedException::becauseOfStatus($response->status());
    }

    /**
     * Google answers 410 for an event deleted in the calendar, Microsoft 404.
     */
    private function isGone(Response $response): bool
    {
        return in_array($response->status(), [404, 410], true);
    }

    private function eventUrl(string $externalId): string
    {
        return $this->eventsUrl().'/'.rawurlencode($externalId);
    }
}
