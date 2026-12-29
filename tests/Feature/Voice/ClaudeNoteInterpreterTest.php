<?php

use Anthropic\Client;
use App\Data\EntryText;
use App\Exceptions\NoteInterpretationFailedException;
use App\Services\Voice\ClaudeNoteInterpreter;
use App\Services\Voice\EntryLanguages;
use App\Services\Voice\EntryTranslationPrompt;
use App\Services\Voice\NoteDraftPrompt;
use App\Services\Voice\SolutionTranslationPrompt;
use Carbon\CarbonImmutable;
use Tests\Fakes\FakeAnthropicTransport;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function claudeMessage(string $text, array $overrides = []): array
{
    return [
        'id' => 'msg_test',
        'type' => 'message',
        'role' => 'assistant',
        'model' => 'claude-opus-5-5',
        'content' => [['type' => 'text', 'text' => $text]],
        'stop_reason' => 'end_turn',
        'stop_sequence' => null,
        'usage' => ['input_tokens' => 120, 'output_tokens' => 40],
        ...$overrides,
    ];
}

function claudeInterpreter(FakeAnthropicTransport $transport): ClaudeNoteInterpreter
{
    $client = new Client(apiKey: 'test-key', requestOptions: ['transporter' => $transport, 'maxRetries' => 0]);

    $languages = new EntryLanguages(['en' => 'English', 'de' => 'Deutsch']);

    return new ClaudeNoteInterpreter(
        $client,
        new NoteDraftPrompt(['important', 'add this as a task'], $languages),
        new EntryTranslationPrompt($languages),
        new SolutionTranslationPrompt($languages),
        'claude-opus-5-5',
    );
}

/**
 * The same short note in both languages, as Claude answers.
 *
 * @return array<string, array{title: string, content: string}>
 */
function milkTexts(): array
{
    return [
        'en' => ['title' => 'Milk', 'content' => 'Buy milk.'],
        'de' => ['title' => 'Milch', 'content' => 'Milch kaufen.'],
    ];
}

it('maps the answer of Claude to a draft', function () {
    $transport = new FakeAnthropicTransport(200, claudeMessage(json_encode([
        'texts' => [
            'en' => ['title' => 'Offer for Ms Schneider', 'content' => 'Send the offer for the new project to Ms Schneider.'],
            'de' => ['title' => 'Angebot an Frau Schneider', 'content' => 'Angebot für das neue Projekt an Frau Schneider schicken.'],
        ],
        'due_date' => '2026-12-16',
    ])));

    $draft = claudeInterpreter($transport)->interpretTranscript('Das ist wichtig …', CarbonImmutable::parse('2026-12-15'), 'en');

    expect($draft->texts)->toHaveKeys(['en', 'de'])
        ->and($draft->texts['en']->title)->toBe('Offer for Ms Schneider')
        ->and($draft->texts['de']->title)->toBe('Angebot an Frau Schneider')
        ->and($draft->texts['de']->content)->toBe('Angebot für das neue Projekt an Frau Schneider schicken.')
        ->and($draft->dueDate?->toDateString())->toBe('2026-12-16')
        ->and($draft->isAiWritten)->toBeTrue();
});

it('sends the transcript with the model, low effort, a JSON schema and the refusal fallback', function () {
    $transport = new FakeAnthropicTransport(200, claudeMessage(json_encode(['texts' => milkTexts()])));

    claudeInterpreter($transport)->interpretTranscript('Buy milk.', CarbonImmutable::parse('2026-12-15'), 'en');

    $request = $transport->requests[0];
    $body = $transport->sentBody();

    expect($request->getUri()->getPath())->toEndWith('/v1/messages')
        ->and($request->getHeaderLine('anthropic-beta'))->toContain('server-side-fallback-2026-07-01')
        ->and($request->getHeaderLine('Authorization'))->toBe('Bearer test-key')
        ->and($body['model'])->toBe('claude-opus-5-5')
        ->and($body['fallbacks'])->toBe('default')
        ->and($body['output_config']['effort'])->toBe('low')
        ->and($body['output_config']['format']['type'])->toBe('json_schema')
        ->and($body['output_config']['format']['schema']['required'])->toBe(['texts'])
        ->and($body['messages'][0]['content'])->toContain('Today is Tuesday, 2026-12-15.')->toContain('Buy milk.')
        ->and($body['system'])->toContain('"important", "add this as a task"')->toContain('en (English), de (Deutsch)');
});

it('writes a draft without a due date when Claude names none', function () {
    $transport = new FakeAnthropicTransport(200, claudeMessage(json_encode(['texts' => milkTexts()])));

    $draft = claudeInterpreter($transport)->interpretTranscript('Buy milk.', CarbonImmutable::parse('2026-12-15'), 'en');

    expect($draft->dueDate)->toBeNull();
});

it('drops a due date that is not a real day', function (string $dueDate) {
    $transport = new FakeAnthropicTransport(200, claudeMessage(json_encode([
        'texts' => milkTexts(), 'due_date' => $dueDate,
    ])));

    $draft = claudeInterpreter($transport)->interpretTranscript('Buy milk.', CarbonImmutable::parse('2026-12-15'), 'en');

    expect($draft->dueDate)->toBeNull()
        ->and($draft->texts['en']->title)->toBe('Milk');
})->with(['tomorrow', '2026-02-30', '16.12.2026', '']);

it('reads the answer after a fallback block', function () {
    $transport = new FakeAnthropicTransport(200, claudeMessage('', [
        'model' => 'claude-opus-4-8',
        'content' => [
            ['type' => 'fallback', 'from' => ['model' => 'claude-opus-5-5'], 'to' => ['model' => 'claude-opus-4-8'], 'trigger' => ['type' => 'refusal', 'category' => null]],
            ['type' => 'text', 'text' => json_encode(['texts' => milkTexts()])],
        ],
    ]));

    $draft = claudeInterpreter($transport)->interpretTranscript('Buy milk.', CarbonImmutable::parse('2026-12-15'), 'en');

    expect($draft->texts['de']->title)->toBe('Milch');
});

it('fails when Claude declines or runs out of tokens', function (string $stopReason) {
    $transport = new FakeAnthropicTransport(200, claudeMessage('', ['content' => [], 'stop_reason' => $stopReason]));

    expect(fn () => claudeInterpreter($transport)->interpretTranscript('Buy milk.', CarbonImmutable::parse('2026-12-15'), 'en'))
        ->toThrow(NoteInterpretationFailedException::class, $stopReason);
})->with(['refusal', 'max_tokens']);

it('fails when the answer has no usable title and content', function (string $text) {
    $transport = new FakeAnthropicTransport(200, claudeMessage($text));

    expect(fn () => claudeInterpreter($transport)->interpretTranscript('Buy milk.', CarbonImmutable::parse('2026-12-15'), 'en'))
        ->toThrow(NoteInterpretationFailedException::class);
})->with([
    'not json' => 'Sure, here is your note.',
    'old answer without languages' => '{"title":"Milk","content":"Buy milk."}',
    'empty title' => '{"texts":{"en":{"title":" ","content":"Buy milk."}}}',
    'missing content' => '{"texts":{"en":{"title":"Milk"}}}',
]);

it('fails when the API answers with an error', function (int $status, string $type) {
    $transport = new FakeAnthropicTransport($status, ['type' => 'error', 'error' => ['type' => $type, 'message' => 'Nope.']]);

    expect(fn () => claudeInterpreter($transport)->interpretTranscript('Buy milk.', CarbonImmutable::parse('2026-12-15'), 'en'))
        ->toThrow(NoteInterpretationFailedException::class);
})->with([
    'wrong key' => [401, 'authentication_error'],
    'rate limited' => [429, 'rate_limit_error'],
    'server error' => [500, 'api_error'],
]);

it('keeps the languages with a usable title and text', function () {
    $transport = new FakeAnthropicTransport(200, claudeMessage(json_encode([
        'texts' => ['en' => ['title' => 'Milk', 'content' => 'Buy milk.'], 'de' => ['title' => ' ', 'content' => 'Milch kaufen.']],
    ])));

    $draft = claudeInterpreter($transport)->interpretTranscript('Buy milk.', CarbonImmutable::parse('2026-12-15'), 'en');

    expect(array_keys($draft->texts))->toBe(['en']);
});

it('translates a typed note into every language', function () {
    $transport = new FakeAnthropicTransport(200, claudeMessage(json_encode(['written_locale' => 'de', 'texts' => milkTexts()])));

    $translation = claudeInterpreter($transport)->translateText(new EntryText('Milch', 'Milch kaufen.'));
    $body = $transport->sentBody();

    expect($translation->writtenLocale)->toBe('de')
        ->and($translation->texts['en']->title)->toBe('Milk')
        ->and($translation->texts['de']->content)->toBe('Milch kaufen.')
        ->and($body['output_config']['format']['schema']['properties']['written_locale']['enum'])->toBe(['en', 'de'])
        ->and($body['messages'][0]['content'])->toContain('<title>Milch</title>')->toContain('Milch kaufen.')
        ->and($body['system'])->toContain('en (English), de (Deutsch)')
        ->and($body['output_config']['effort'])->toBe('medium')
        ->and($body['output_config']['format']['schema']['properties']['texts']['required'])->toBe(['en', 'de']);
});

it('fails to translate when Claude names no language of the app as the one written in', function (mixed $writtenLocale) {
    $transport = new FakeAnthropicTransport(200, claudeMessage(json_encode(['written_locale' => $writtenLocale, 'texts' => milkTexts()])));

    expect(fn () => claudeInterpreter($transport)->translateText(new EntryText('Milch', 'Milch kaufen.')))
        ->toThrow(NoteInterpretationFailedException::class);
})->with(['missing' => null, 'unknown' => 'fr']);

it('translates a solution and tells which language it was written in', function () {
    $transport = new FakeAnthropicTransport(200, claudeMessage(json_encode([
        'written_locale' => 'de',
        'texts' => ['en' => "1. Call the office.\nhttps://example.org", 'de' => "1. Das Amt anrufen.\nhttps://example.org"],
    ])));

    $translation = claudeInterpreter($transport)->translateContent("1. Das Amt anrufen.\nhttps://example.org");
    $body = $transport->sentBody();

    expect($translation->writtenLocale)->toBe('de')
        ->and($translation->texts['en'])->toBe("1. Call the office.\nhttps://example.org")
        ->and($body['messages'][0]['content'])->toContain('<text>')->toContain('Das Amt anrufen.')
        ->and($body['system'])->toContain('en (English), de (Deutsch)')->toContain('web address')
        ->and($body['output_config']['format']['schema']['properties']['texts']['required'])->toBe(['en', 'de']);
});

it('fails to translate a solution when Claude names no language of the app', function () {
    $transport = new FakeAnthropicTransport(200, claudeMessage(json_encode(['written_locale' => 'fr', 'texts' => ['en' => 'Call.', 'de' => 'Anrufen.']])));

    expect(fn () => claudeInterpreter($transport)->translateContent('Appeler.'))->toThrow(NoteInterpretationFailedException::class);
});

it('fails to translate when Claude declines', function () {
    $transport = new FakeAnthropicTransport(200, claudeMessage('', ['content' => [], 'stop_reason' => 'refusal']));

    expect(fn () => claudeInterpreter($transport)->translateText(new EntryText('Milch', 'Milch kaufen.')))
        ->toThrow(NoteInterpretationFailedException::class, 'refusal');
});
