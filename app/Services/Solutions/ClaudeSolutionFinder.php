<?php

namespace App\Services\Solutions;

use Anthropic\Beta\Messages\BetaCitationsWebSearchResultLocation;
use Anthropic\Beta\Messages\BetaMessage;
use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Beta\Messages\BetaWebSearchToolResultBlock;
use Anthropic\Client;
use Anthropic\Core\Exceptions\AnthropicException;
use App\Contracts\EntryInterface;
use App\Contracts\SolutionFinderInterface;
use App\Data\SolutionDraft;
use App\Enums\SolutionStatusEnum;
use App\Exceptions\SolutionSearchFailedException;
use App\Models\Solution;
use App\Models\User;
use Carbon\CarbonImmutable;
use Psr\Http\Client\ClientInterface;

/**
 * Lets Claude search the web for a solution, with the API key of the entry's owner.
 */
final readonly class ClaudeSolutionFinder implements SolutionFinderInterface
{
    private const string FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    /** The first answer researches the entry from scratch. */
    private const array FIRST_SEARCH = ['effort' => 'medium', 'max_searches' => 5, 'max_tokens' => 8000];

    /** A follow-up builds on that research, so it gets by with less thinking and fewer searches. */
    private const array FOLLOW_UP = ['effort' => 'low', 'max_searches' => 2, 'max_tokens' => 4000];

    /** The API may pause a long search turn; it is resumed this many times at most. */
    private const int MAX_CONTINUATIONS = 3;

    /** Blocks that are not part of the written answer and do not end it either. */
    private const array THINKING_BLOCK_TYPES = ['thinking', 'redacted_thinking'];

    public function __construct(
        private SolutionPrompt $prompt,
        private string $model,
        private float $timeoutSeconds,
        private ?ClientInterface $transporter = null,
    ) {}

    public function findSolutionFor(EntryInterface $entry): SolutionDraft
    {
        return $this->ask($entry, [$this->entryMessage($entry)], self::FIRST_SEARCH);
    }

    public function answerFollowUp(Solution $solution): SolutionDraft
    {
        return $this->ask($solution->solvable, $this->conversationOf($solution), self::FOLLOW_UP);
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  array{effort: 'low'|'medium', max_searches: int, max_tokens: int}  $budget
     */
    private function ask(EntryInterface $entry, array $messages, array $budget): SolutionDraft
    {
        $client = $this->makeClientFor($entry->user);
        $message = $this->request($client, $messages, $budget);

        for ($round = 0; $message->stopReason === 'pause_turn' && $round < self::MAX_CONTINUATIONS; $round++) {
            $messages[] = ['role' => 'assistant', 'content' => $message->content];
            $message = $this->request($client, $messages, $budget);
        }

        if ($message->stopReason !== 'end_turn') {
            throw SolutionSearchFailedException::becauseClaudeStopped((string) $message->stopReason);
        }

        return $this->mapToDraft($message);
    }

    /**
     * @return array{role: string, content: string}
     */
    private function entryMessage(EntryInterface $entry): array
    {
        return ['role' => 'user', 'content' => $this->prompt->userMessage($entry, CarbonImmutable::now())];
    }

    /**
     * The entry, the solution and the chat so far. Only the written texts are
     * sent, never the web pages Claude read for them: those are many times
     * longer and Claude can search again when it needs one.
     *
     * @return list<array<string, mixed>>
     */
    private function conversationOf(Solution $solution): array
    {
        $conversation = [
            $this->entryMessage($solution->solvable),
            ['role' => 'assistant', 'content' => (string) $solution->content],
        ];

        foreach ($solution->messages()->where('status', SolutionStatusEnum::Found)->get() as $message) {
            $conversation[] = ['role' => $message->role->value, 'content' => (string) $message->content];
        }

        return $conversation;
    }

    private function makeClientFor(User $user): Client
    {
        if (! $user->canUseClaude()) {
            throw SolutionSearchFailedException::becauseApiKeyIsMissing();
        }

        return new Client(apiKey: (string) $user->claude_api_key, requestOptions: $this->requestOptions());
    }

    /**
     * The SDK applies a timeout only to its own HTTP client. A transporter
     * handed in from outside, as tests do, keeps its own.
     *
     * @return array<string, mixed>
     */
    private function requestOptions(): array
    {
        return $this->transporter === null
            ? ['timeout' => $this->timeoutSeconds, 'maxRetries' => 1]
            : ['transporter' => $this->transporter, 'maxRetries' => 0];
    }

    /**
     * @param  list<array<string, mixed>>  $messages
     * @param  array{effort: 'low'|'medium', max_searches: int, max_tokens: int}  $budget
     */
    private function request(Client $client, array $messages, array $budget): BetaMessage
    {
        try {
            return $client->beta->messages->create(
                maxTokens: $budget['max_tokens'],
                // A paused turn is sent back as the response objects it came in.
                messages: $messages, // @phpstan-ignore argument.type
                model: $this->model,
                system: $this->prompt->systemPrompt(),
                tools: [['type' => 'web_search_20260318', 'name' => 'web_search', 'max_uses' => $budget['max_searches']]],
                outputConfig: ['effort' => $budget['effort']],
                // Cached input costs a tenth: the pages of a paused search and a chat that goes on within minutes.
                cacheControl: ['type' => 'ephemeral'],
                fallbacks: 'default',
                betas: [self::FALLBACK_BETA],
            );
        } catch (AnthropicException $exception) {
            throw SolutionSearchFailedException::becauseRequestFailed($exception);
        }
    }

    private function mapToDraft(BetaMessage $message): SolutionDraft
    {
        $answer = $this->answerBlocks($message);
        $content = trim(implode('', array_map(fn (BetaTextBlock $block): string => $block->text, $answer)));

        if ($content === '') {
            throw SolutionSearchFailedException::becauseAnswerWasEmpty();
        }

        $sources = $this->sourcesOf($answer);

        return new SolutionDraft($content, $sources === [] ? $this->searchedPagesNamedIn($content, $message) : $sources);
    }

    /**
     * The answer is the text after the last search. Text before it is Claude
     * saying what it is about to look up.
     *
     * @return list<BetaTextBlock>
     */
    private function answerBlocks(BetaMessage $message): array
    {
        $answer = [];

        foreach ($message->content as $block) {
            if ($block instanceof BetaTextBlock) {
                $answer[] = $block;
            } elseif (! in_array($block->type, self::THINKING_BLOCK_TYPES, true)) {
                $answer = [];
            }
        }

        return $answer;
    }

    /**
     * Every web page the answer cites, once.
     *
     * @param  list<BetaTextBlock>  $answer
     * @return list<array{title: string, url: string}>
     */
    private function sourcesOf(array $answer): array
    {
        $sources = [];

        foreach ($answer as $block) {
            foreach ($block->citations ?? [] as $citation) {
                if ($citation instanceof BetaCitationsWebSearchResultLocation) {
                    $sources[$citation->url] = ['title' => $citation->title ?? $citation->url, 'url' => $citation->url];
                }
            }
        }

        return array_values($sources);
    }

    /**
     * Claude does not always attach citations. Then the sources are the pages
     * it found whose web address appears in the answer.
     *
     * @return list<array{title: string, url: string}>
     */
    private function searchedPagesNamedIn(string $content, BetaMessage $message): array
    {
        $sources = [];

        foreach ($message->content as $block) {
            $results = $block instanceof BetaWebSearchToolResultBlock && is_array($block->content) ? $block->content : [];

            foreach ($results as $result) {
                if ($this->namesPage($content, $result->url)) {
                    $sources[$result->url] = ['title' => $result->title, 'url' => $result->url];
                }
            }
        }

        return array_values($sources);
    }

    /**
     * True when the text contains the address with or without "https://" and "www.".
     */
    private function namesPage(string $content, string $url): bool
    {
        $address = rtrim((string) preg_replace('#^https?://(www\.)?#i', '', $url), '/');

        return $address !== '' && str_contains(mb_strtolower($content), mb_strtolower($address));
    }
}
