<?php

namespace App\Contracts;

use App\Exceptions\NothingHeardException;
use App\Exceptions\TranscriptionFailedException;

interface SpeechTranscriberInterface
{
    /**
     * Turn the speech in an audio file into text.
     *
     * @throws NothingHeardException when the recording holds no speech
     * @throws TranscriptionFailedException when the audio cannot be processed
     */
    public function transcribeAudio(string $audioPath): string;
}
