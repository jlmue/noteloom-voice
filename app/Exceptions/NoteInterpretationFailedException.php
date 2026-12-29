<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Claude could not write a draft. The note is then saved from the raw transcript.
 */
class NoteInterpretationFailedException extends RuntimeException
{
    public static function becauseRequestFailed(Throwable $cause): self
    {
        return new self('The request to Claude failed: '.$cause->getMessage(), previous: $cause);
    }

    public static function becauseClaudeStopped(string $stopReason): self
    {
        return new self("Claude ended the answer early with stop reason \"{$stopReason}\".");
    }

    public static function becauseAnswerWasUnusable(): self
    {
        return new self('Claude answered without a usable title and content.');
    }
}
