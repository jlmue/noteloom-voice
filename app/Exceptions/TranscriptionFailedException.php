<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

/**
 * ffmpeg or whisper.cpp could not process a recording. Reported so the cause lands in the log.
 */
class TranscriptionFailedException extends RuntimeException
{
    public static function becauseConversionFailed(string $errorOutput): self
    {
        return new self('ffmpeg could not convert the recording: '.self::lastLines($errorOutput));
    }

    public static function becauseSpeechModelFailed(string $errorOutput): self
    {
        return new self('whisper.cpp could not transcribe the recording: '.self::lastLines($errorOutput));
    }

    public static function becauseToolTimedOut(string $binary, Throwable $cause): self
    {
        return new self("{$binary} did not finish in time.", previous: $cause);
    }

    /**
     * Command line tools print their reason last, so the tail is what helps in the log.
     */
    private static function lastLines(string $output): string
    {
        return implode(' | ', array_slice(explode("\n", trim($output)), -3));
    }
}
