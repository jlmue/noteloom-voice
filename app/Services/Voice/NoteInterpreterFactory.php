<?php

namespace App\Services\Voice;

use Anthropic\Client;
use App\Contracts\NoteInterpreterFactoryInterface;
use App\Contracts\NoteInterpreterInterface;
use App\Models\User;

/**
 * Every user brings their own Claude API key, so the interpreter is built per user.
 */
final readonly class NoteInterpreterFactory implements NoteInterpreterFactoryInterface
{
    public function __construct(
        private PlainNoteInterpreter $plainInterpreter,
        private NoteDraftPrompt $draftPrompt,
        private EntryTranslationPrompt $translationPrompt,
        private SolutionTranslationPrompt $contentTranslationPrompt,
        private string $model,
        private float $timeoutSeconds,
    ) {}

    public function makeInterpreterFor(User $user): NoteInterpreterInterface
    {
        if (! $user->canUseClaude()) {
            return $this->plainInterpreter;
        }

        return new ClaudeNoteInterpreter(
            $this->makeClient((string) $user->claude_api_key),
            $this->draftPrompt,
            $this->translationPrompt,
            $this->contentTranslationPrompt,
            $this->model,
        );
    }

    private function makeClient(string $apiKey): Client
    {
        return new Client(
            apiKey: $apiKey,
            requestOptions: ['timeout' => $this->timeoutSeconds, 'maxRetries' => 1],
        );
    }
}
