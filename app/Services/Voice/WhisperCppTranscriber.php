<?php

namespace App\Services\Voice;

use App\Contracts\SpeechTranscriberInterface;
use App\Exceptions\NothingHeardException;
use App\Exceptions\TranscriptionFailedException;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Transcribes speech on this machine: ffmpeg converts it to 16 kHz mono WAV, whisper.cpp prints the text.
 */
final readonly class WhisperCppTranscriber implements SpeechTranscriberInterface
{
    public function __construct(
        private string $ffmpegBinary,
        private string $whisperBinary,
        private string $modelPath,
        private string $language,
        private int $timeoutSeconds,
        private int $maxRecordingSeconds,
        private float $silenceThresholdDb,
    ) {}

    public function transcribeAudio(string $audioPath): string
    {
        $wavPath = sys_get_temp_dir().'/'.Str::uuid()->toString().'.wav';

        try {
            $this->convertToWav($audioPath, $wavPath);

            return $this->readSpokenText($this->runSpeechModel($wavPath));
        } finally {
            File::delete($wavPath);
        }
    }

    /**
     * Convert the recording and measure its volume in the same ffmpeg run.
     */
    private function convertToWav(string $audioPath, string $wavPath): void
    {
        $result = $this->runTool([
            $this->ffmpegBinary, '-hide_banner', '-nostdin', '-y',
            '-i', $audioPath,
            '-t', (string) $this->maxRecordingSeconds,
            '-vn', '-af', 'volumedetect',
            '-ar', '16000', '-ac', '1', '-c:a', 'pcm_s16le',
            $wavPath,
        ]);

        if ($result->failed()) {
            throw TranscriptionFailedException::becauseConversionFailed($result->errorOutput());
        }

        if ($this->isSilent($result->errorOutput())) {
            throw new NothingHeardException;
        }
    }

    /**
     * whisper.cpp invents words for silence, so silent recordings stop here.
     */
    private function isSilent(string $ffmpegReport): bool
    {
        if (preg_match('/max_volume: (-inf|-?[\d.]+) dB/', $ffmpegReport, $match) !== 1) {
            return false;
        }

        return $match[1] === '-inf' || (float) $match[1] < $this->silenceThresholdDb;
    }

    private function runSpeechModel(string $wavPath): string
    {
        $result = $this->runTool([
            $this->whisperBinary,
            '--model', $this->modelPath,
            '--file', $wavPath,
            '--language', $this->language,
            '--no-timestamps', '--no-prints', '--suppress-nst',
        ]);

        if ($result->failed()) {
            throw TranscriptionFailedException::becauseSpeechModelFailed($result->errorOutput());
        }

        return $result->output();
    }

    /**
     * Drop sound markers such as "[BLANK_AUDIO]" or "(music)" and keep the words.
     */
    private function readSpokenText(string $modelOutput): string
    {
        $withoutSoundMarkers = preg_replace('/\[[^\]]*\]|\([^)]*\)/u', ' ', $modelOutput);
        $spokenText = Str::squish((string) $withoutSoundMarkers);

        if (preg_match('/\p{L}/u', $spokenText) !== 1) {
            throw new NothingHeardException;
        }

        return $spokenText;
    }

    /**
     * @param  list<string>  $command
     */
    private function runTool(array $command): ProcessResult
    {
        try {
            return Process::timeout($this->timeoutSeconds)->run($command);
        } catch (ProcessTimedOutException $exception) {
            throw TranscriptionFailedException::becauseToolTimedOut($command[0], $exception);
        }
    }
}
