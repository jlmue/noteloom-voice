<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Claude could not research a solution. Reported so the cause lands in the log.
 */
class SolutionSearchFailedException extends RuntimeException
{
    public static function becauseApiKeyIsMissing(): self
    {
        return new self('The owner of the note has no Claude API key.');
    }

    public static function becauseRequestFailed(Throwable $cause): self
    {
        return new self('The request to Claude failed: '.$cause->getMessage(), previous: $cause);
    }

    public static function becauseClaudeStopped(string $stopReason): self
    {
        return new self("Claude stopped with \"{$stopReason}\" before it finished the solution.");
    }

    public static function becauseAnswerWasEmpty(): self
    {
        return new self('Claude answered without a solution.');
    }
}
