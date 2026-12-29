<?php

namespace App\Providers;

use App\Contracts\NoteInterpreterFactoryInterface;
use App\Contracts\SolutionFinderInterface;
use App\Contracts\SpeechTranscriberInterface;
use App\Services\Solutions\ClaudeSolutionFinder;
use App\Services\Solutions\SolutionPrompt;
use App\Services\Voice\EntryLanguages;
use App\Services\Voice\EntryTranslationPrompt;
use App\Services\Voice\NoteDraftPrompt;
use App\Services\Voice\NoteInterpreterFactory;
use App\Services\Voice\PlainNoteInterpreter;
use App\Services\Voice\SolutionTranslationPrompt;
use App\Services\Voice\VoiceCommandDetector;
use App\Services\Voice\WhisperCppTranscriber;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the voice pipeline from config/voice.php and config/services.php.
 * The Claude API key is not in the config: every user saves their own in the profile.
 */
class VoiceServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(SpeechTranscriberInterface::class, fn (): SpeechTranscriberInterface => $this->makeTranscriber());
        $this->app->bind(NoteInterpreterFactoryInterface::class, fn (): NoteInterpreterFactoryInterface => $this->makeInterpreterFactory());
        $this->app->bind(SolutionFinderInterface::class, fn (): SolutionFinderInterface => new ClaudeSolutionFinder(
            new SolutionPrompt,
            config()->string('services.anthropic.model'),
            config()->float('services.anthropic.search_timeout_seconds'),
        ));
        $this->app->bind(VoiceCommandDetector::class, fn (): VoiceCommandDetector => new VoiceCommandDetector(
            $this->phrases('important'),
            $this->phrases('task'),
        ));
    }

    private function makeTranscriber(): WhisperCppTranscriber
    {
        return new WhisperCppTranscriber(
            ffmpegBinary: config()->string('voice.ffmpeg.binary'),
            whisperBinary: config()->string('voice.whisper.binary'),
            modelPath: config()->string('voice.whisper.model'),
            language: config()->string('voice.whisper.language'),
            timeoutSeconds: config()->integer('voice.whisper.timeout_seconds'),
            maxRecordingSeconds: config()->integer('voice.recording.max_seconds'),
            silenceThresholdDb: config()->float('voice.recording.silence_threshold_db'),
        );
    }

    private function makeInterpreterFactory(): NoteInterpreterFactory
    {
        return new NoteInterpreterFactory(
            new PlainNoteInterpreter,
            new NoteDraftPrompt([...$this->phrases('important'), ...$this->phrases('task')], $this->entryLanguages()),
            new EntryTranslationPrompt($this->entryLanguages()),
            new SolutionTranslationPrompt($this->entryLanguages()),
            config()->string('services.anthropic.model'),
            config()->float('services.anthropic.timeout_seconds'),
        );
    }

    /**
     * The locales notes and tasks are kept in, each with the name the language menu shows.
     */
    private function entryLanguages(): EntryLanguages
    {
        return new EntryLanguages(array_intersect_key(
            config()->array('translation.supported_locales'),
            array_flip(config()->array('translatable.locales')),
        ));
    }

    /**
     * @return list<string>
     */
    private function phrases(string $command): array
    {
        return array_values(config()->array("voice.keywords.{$command}"));
    }
}
