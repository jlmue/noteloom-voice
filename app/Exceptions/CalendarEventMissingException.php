<?php

namespace App\Exceptions;

/**
 * The event to change is gone from the calendar, most likely deleted there by hand.
 */
class CalendarEventMissingException extends CalendarException
{
    public static function becauseProviderDoesNotKnowIt(): self
    {
        return new self('The calendar no longer has the event.');
    }
}
