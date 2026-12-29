<?php

namespace App\Enums;

/**
 * Why a recording did not become a note, and what the user is told about it.
 */
enum RecordingFailureEnum: string
{
    case NothingHeard = 'nothing_heard';
    case TranscriptionFailed = 'transcription_failed';

    public function message(): string
    {
        return match ($this) {
            self::NothingHeard => __('I could not hear anything. Please try again, a little closer to the microphone.'),
            self::TranscriptionFailed => __('The recording could not be transcribed. Please try again.'),
        };
    }
}
