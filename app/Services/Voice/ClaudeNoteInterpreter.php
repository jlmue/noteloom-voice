<?php

namespace App\Services\Voice;

use Anthropic\Beta\Messages\BetaMessage;
use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use App\Contracts\NoteInterpreterInterface;
use App\Data\ContentTranslation;
use App\Data\EntryText;
use App\Data\EntryTranslation;
use App\Data\NoteDraft;
use App\Exceptions\NoteInterpretationFailedException;
use Carbon\CarbonImmutable;

/**
 * Lets Claude write the title and text of a note in every language of the
 * app, work out a spoken due date and translate typed notes.
 *
 * This is the only class that writes notes with the Claude API.
 */
final readonly class ClaudeNoteInterpreter implements NoteInterpreterInterface
{
    /**
     * Lets the API answer with a recommended fallback model when a safety
     * classifier declines the request on the configured model.
     */
    private const string FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    private const int MAX_TOKENS = 4096;

    /** A write-up may be short; a translation must stay close to every word. */
    private const string DRAFT_EFFORT = 'low';

    private const string TRANSLATION_EFFORT = 'medium';

    public function __construct(
        private Client $client,
        private NoteDraftPrompt $draftPrompt,
        private EntryTranslationPrompt $translationPrompt,
        private SolutionTranslationPrompt $contentTranslationPrompt,
        private string $model,
    ) {}

    public function interpretTranscript(string $transcript, CarbonImmutable $today, string $locale): NoteDraft
    {
        $answer = $this->requestAnswer(
            $this->draftPrompt->systemPrompt(),
            $this->draftPrompt->userMessage($transcript, $today),
            $this->draftPrompt->answerSchema(),
            self::DRAFT_EFFORT,
        );

        return new NoteDraft($this->mapToTexts($answer), $this->parseDueDate($answer['due_date'] ?? null), isAiWritten: true);
    }

    public function translateText(EntryText $text): EntryTranslation
    {
        $answer = $this->requestAnswer(
            $this->translationPrompt->systemPrompt(),
            $this->translationPrompt->userMessage($text),
            $this->translationPrompt->answerSchema(),
            self::TRANSLATION_EFFORT,
        );
        $texts = $this->mapToTexts($answer);
        $writtenLocale = $answer['written_locale'] ?? null;

        if (! is_string($writtenLocale) || ! array_key_exists($writtenLocale, $texts)) {
            throw NoteInterpretationFailedException::becauseAnswerWasUnusable();
        }

        return new EntryTranslation($writtenLocale, $texts);
    }

    public function translateContent(string $content): ContentTranslation
    {
        $answer = $this->requestAnswer(
            $this->contentTranslationPrompt->systemPrompt(),
            $this->contentTranslationPrompt->userMessage($content),
            $this->contentTranslationPrompt->answerSchema(),
            self::TRANSLATION_EFFORT,
        );
        $texts = array_filter(
            is_array($answer['texts'] ?? null) ? $answer['texts'] : [],
            fn (mixed $text, mixed $locale): bool => is_string($locale) && is_string($text) && trim($text) !== '',
            ARRAY_FILTER_USE_BOTH,
        );
        $writtenLocale = $answer['written_locale'] ?? null;

        if (! is_string($writtenLocale) || ! array_key_exists($writtenLocale, $texts)) {
            throw NoteInterpretationFailedException::becauseAnswerWasUnusable();
        }

        return new ContentTranslation($writtenLocale, array_map(trim(...), $texts));
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  'low'|'medium'  $effort
     * @return array<array-key, mixed>
     */
    private function requestAnswer(string $system, string $userMessage, array $schema, string $effort): array
    {
        $message = $this->sendMessage($system, $userMessage, $schema, $effort);

        if ($message->stopReason !== 'end_turn') {
            throw NoteInterpretationFailedException::becauseClaudeStopped((string) $message->stopReason);
        }

        return $this->readAnswer($message);
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  'low'|'medium'  $effort
     */
    private function sendMessage(string $system, string $userMessage, array $schema, string $effort): BetaMessage
    {
        try {
            return $this->client->beta->messages->create(
                maxTokens: self::MAX_TOKENS,
                messages: [['role' => 'user', 'content' => $userMessage]],
                model: $this->model,
                system: $system,
                outputConfig: [
                    'effort' => $effort,
                    'format' => ['type' => 'json_schema', 'schema' => $schema],
                ],
                fallbacks: 'default',
                betas: [self::FALLBACK_BETA],
            );
        } catch (AnthropicException $exception) {
            throw NoteInterpretationFailedException::becauseRequestFailed($exception);
        }
    }

    /**
     * The answer is the JSON in the text blocks of the message.
     *
     * @return array<array-key, mixed>
     */
    private function readAnswer(BetaMessage $message): array
    {
        $json = '';

        foreach ($message->content as $block) {
            if ($block instanceof BetaTextBlock) {
                $json .= $block->text;
            }
        }

        $answer = json_decode($json, true);

        return is_array($answer) ? $answer : [];
    }

    /**
     * The usable title and text of every language Claude wrote.
     *
     * @param  array<array-key, mixed>  $answer
     * @return array<string, EntryText>
     */
    private function mapToTexts(array $answer): array
    {
        $texts = [];

        foreach (is_array($answer['texts'] ?? null) ? $answer['texts'] : [] as $locale => $text) {
            $title = is_array($text) ? ($text['title'] ?? null) : null;
            $content = is_array($text) ? ($text['content'] ?? null) : null;

            if (is_string($locale) && is_string($title) && is_string($content) && trim($title) !== '' && trim($content) !== '') {
                $texts[$locale] = EntryText::fromWrittenText($title, $content);
            }
        }

        return $texts === [] ? throw NoteInterpretationFailedException::becauseAnswerWasUnusable() : $texts;
    }

    /**
     * A due date that is not a real calendar day is dropped, the note itself is still good.
     */
    private function parseDueDate(mixed $dueDate): ?CarbonImmutable
    {
        if (! is_string($dueDate) || ! CarbonImmutable::canBeCreatedFromFormat($dueDate, 'Y-m-d')) {
            return null;
        }

        $day = CarbonImmutable::createFromFormat('!Y-m-d', $dueDate);

        // "2026-02-30" parses by rolling over into March, which nobody said.
        return $day?->toDateString() === $dueDate ? $day : null;
    }
}
