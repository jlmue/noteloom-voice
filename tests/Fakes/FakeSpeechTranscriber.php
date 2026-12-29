<?php

namespace Tests\Fakes;

use App\Contracts\SpeechTranscriberInterface;
use Throwable;

/**
 * Stands in for whisper.cpp: returns a fixed transcript or throws a fixed failure.
 */
final readonly class FakeSpeechTranscriber implements SpeechTranscriberInterface
{
    public function __construct(private string|Throwable $result) {}

    public function transcribeAudio(string $audioPath): string
    {
        if ($this->result instanceof Throwable) {
            throw $this->result;
        }

        return $this->result;
    }
}
