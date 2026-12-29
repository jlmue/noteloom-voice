<?php

namespace App\Exceptions;

use App\Enums\CalendarErrorEnum;

/**
 * The calendar no longer lets this application in. Trying again cannot help:
 * the user has to connect once more.
 */
class CalendarAccessLostException extends CalendarException
{
    private function __construct(string $message, public readonly CalendarErrorEnum $reason)
    {
        parent::__construct($message);
    }

    public static function becauseAccessWasRevoked(): self
    {
        return new self('The calendar provider no longer accepts the refresh token.', CalendarErrorEnum::AccessRevoked);
    }

    public static function becauseCredentialsWereRejected(): self
    {
        return new self('The calendar provider rejected the saved credentials.', CalendarErrorEnum::CredentialsRejected);
    }
}
