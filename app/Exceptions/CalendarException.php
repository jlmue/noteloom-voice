<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Anything that goes wrong between this application and a user's calendar.
 * The messages never contain credentials, tokens or response bodies.
 */
abstract class CalendarException extends RuntimeException {}
