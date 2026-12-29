<?php

namespace App\Exceptions;

/**
 * A request to a calendar failed. Whether a later attempt may succeed decides
 * if the queue tries again.
 */
class CalendarSyncFailedException extends CalendarException
{
    private function __construct(string $message, public readonly bool $isRetryable)
    {
        parent::__construct($message);
    }

    public static function becauseServerDidNotAnswer(): self
    {
        return new self('The calendar server did not answer.', isRetryable: true);
    }

    /**
     * Too many requests, an expired access token and server errors pass; any
     * other answer would be the same next time.
     */
    public static function becauseOfStatus(int $status): self
    {
        $isRetryable = in_array($status, [401, 403, 408, 429], true) || $status >= 500;

        return new self("The calendar server answered with status {$status}.", $isRetryable);
    }

    public static function becauseAnswerWasIncomplete(): self
    {
        return new self('The calendar provider answered without the expected data.', isRetryable: false);
    }

    public static function becauseAddressIsNotAllowed(): self
    {
        return new self('The calendar address is not one this application may call.', isRetryable: false);
    }
}
