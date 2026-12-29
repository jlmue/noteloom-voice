<?php

namespace App\Services\Voice;

use App\Data\VoiceCommands;
use Illuminate\Support\Str;

/**
 * Finds the spoken commands in a transcript.
 *
 * The rules are plain text matching on purpose: the same sentence always
 * gives the same result, and the phrases live in config/voice.php.
 */
final readonly class VoiceCommandDetector
{
    /**
     * @param  list<string>  $importantPhrases
     * @param  list<string>  $taskPhrases
     */
    public function __construct(
        private array $importantPhrases,
        private array $taskPhrases,
    ) {}

    public function detectCommands(string $transcript): VoiceCommands
    {
        $spokenWords = $this->normalizeToWords($transcript);

        return new VoiceCommands(
            isImportant: $this->containsAnyPhrase($spokenWords, $this->importantPhrases),
            isTask: $this->containsAnyPhrase($spokenWords, $this->taskPhrases),
        );
    }

    /**
     * @param  list<string>  $phrases
     */
    private function containsAnyPhrase(string $spokenWords, array $phrases): bool
    {
        return array_any(
            $phrases,
            fn (string $phrase): bool => str_contains($spokenWords, $this->normalizeToWords($phrase)),
        );
    }

    /**
     * Lower-case words with one space between and around them.
     *
     * The surrounding spaces make a phrase match whole words only:
     * " wichtig " is found in " das ist wichtig " but not in " unwichtig ".
     */
    private function normalizeToWords(string $text): string
    {
        $words = preg_replace('/[^\p{L}\p{N}]+/u', ' ', Str::lower($text));

        return ' '.trim((string) $words).' ';
    }
}
