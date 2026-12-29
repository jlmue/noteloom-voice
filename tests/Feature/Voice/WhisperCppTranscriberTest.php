<?php

use App\Exceptions\NothingHeardException;
use App\Exceptions\TranscriptionFailedException;
use App\Services\Voice\WhisperCppTranscriber;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

function transcriber(): WhisperCppTranscriber
{
    return new WhisperCppTranscriber(
        ffmpegBinary: 'ffmpeg',
        whisperBinary: 'whisper-cli',
        modelPath: '/models/ggml-test.bin',
        language: 'auto',
        timeoutSeconds: 60,
        maxRecordingSeconds: 120,
        silenceThresholdDb: -50.0,
    );
}

function ranTool(string $binary): Closure
{
    return fn (PendingProcess $process): bool => is_array($process->command) && $process->command[0] === $binary;
}

it('converts the recording and returns the spoken text', function () {
    Process::fake([
        '*ffmpeg*' => Process::result(errorOutput: '[Parsed_volumedetect_0 @ 0x1] max_volume: -8.4 dB'),
        '*whisper-cli*' => Process::result(output: "\n Das ist wichtig.\n Angebot an Frau Schneider schicken.\n"),
    ]);

    expect(transcriber()->transcribeAudio('/tmp/recording.webm'))
        ->toBe('Das ist wichtig. Angebot an Frau Schneider schicken.');

    Process::assertRan(fn (PendingProcess $process): bool => ranTool('ffmpeg')($process)
        && in_array('/tmp/recording.webm', $process->command, true)
        && in_array('16000', $process->command, true)
        && $process->timeout === 60);

    Process::assertRan(fn (PendingProcess $process): bool => ranTool('whisper-cli')($process)
        && in_array('/models/ggml-test.bin', $process->command, true));
});

it('removes sound markers from the transcript', function () {
    Process::fake([
        '*ffmpeg*' => Process::result(errorOutput: 'max_volume: -10.0 dB'),
        '*whisper-cli*' => Process::result(output: ' [MUSIC] Buy milk. (door closes) '),
    ]);

    expect(transcriber()->transcribeAudio('/tmp/recording.webm'))->toBe('Buy milk.');
});

it('stops at a silent recording before the speech model runs', function (string $volume) {
    Process::fake([
        '*ffmpeg*' => Process::result(errorOutput: "max_volume: {$volume} dB"),
    ]);

    expect(fn () => transcriber()->transcribeAudio('/tmp/recording.webm'))->toThrow(NothingHeardException::class);

    Process::assertDidntRun(ranTool('whisper-cli'));
})->with(['-91.0', '-63.5', '-inf']);

it('hears nothing when the speech model returns no words', function () {
    Process::fake([
        '*ffmpeg*' => Process::result(errorOutput: 'max_volume: -20.0 dB'),
        '*whisper-cli*' => Process::result(output: " [BLANK_AUDIO]\n"),
    ]);

    expect(fn () => transcriber()->transcribeAudio('/tmp/recording.webm'))->toThrow(NothingHeardException::class);
});

it('fails when ffmpeg cannot read the recording', function () {
    Process::fake([
        '*ffmpeg*' => Process::result(errorOutput: 'Invalid data found when processing input', exitCode: 1),
    ]);

    expect(fn () => transcriber()->transcribeAudio('/tmp/recording.webm'))
        ->toThrow(TranscriptionFailedException::class, 'Invalid data found');
});

it('fails when the speech model crashes', function () {
    Process::fake([
        '*ffmpeg*' => Process::result(errorOutput: 'max_volume: -20.0 dB'),
        '*whisper-cli*' => Process::result(errorOutput: 'failed to load model', exitCode: 3),
    ]);

    expect(fn () => transcriber()->transcribeAudio('/tmp/recording.webm'))
        ->toThrow(TranscriptionFailedException::class, 'failed to load model');
});
