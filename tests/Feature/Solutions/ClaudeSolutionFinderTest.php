<?php

use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use App\Exceptions\SolutionSearchFailedException;
use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use App\Services\Solutions\ClaudeSolutionFinder;
use App\Services\Solutions\SolutionPrompt;
use Tests\Fakes\FakeAnthropicTransport;

/**
 * @param  list<array<string, mixed>>  $content
 * @return array<string, mixed>
 */
function searchAnswer(array $content, string $stopReason = 'end_turn'): array
{
    return [
        'id' => 'msg_test',
        'type' => 'message',
        'role' => 'assistant',
        'model' => 'claude-opus-5-5',
        'content' => $content,
        'stop_reason' => $stopReason,
        'stop_sequence' => null,
        'usage' => ['input_tokens' => 900, 'output_tokens' => 200],
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function searchedContent(): array
{
    return [
        ['type' => 'text', 'text' => 'I will look up the opening hours.'],
        ['type' => 'server_tool_use', 'id' => 'srvtoolu_1', 'name' => 'web_search', 'input' => ['query' => 'registry office opening hours']],
        ['type' => 'web_search_tool_result', 'tool_use_id' => 'srvtoolu_1', 'content' => [
            ['type' => 'web_search_result', 'url' => 'https://example.org/office', 'title' => 'Registry office', 'encrypted_content' => 'abc', 'page_age' => null],
        ]],
        ['type' => 'text', 'text' => 'Book an appointment online. '],
        ['type' => 'text', 'text' => 'The office opens at 8 am.', 'citations' => [
            ['type' => 'web_search_result_location', 'url' => 'https://example.org/office', 'title' => 'Registry office', 'encrypted_index' => 'idx', 'cited_text' => 'Open from 8 am'],
            ['type' => 'web_search_result_location', 'url' => 'https://example.org/office', 'title' => 'Registry office', 'encrypted_index' => 'idx2', 'cited_text' => 'Appointments online'],
        ]],
    ];
}

function solutionFinder(FakeAnthropicTransport $transport): ClaudeSolutionFinder
{
    return new ClaudeSolutionFinder(new SolutionPrompt, 'claude-opus-5-5', 30, $transport);
}

function taskOfUserWithKey(): Task
{
    return Task::factory()
        ->for(User::factory()->create(['claude_api_key' => 'sk-ant-api03-user_key-0123456789abcdef']))
        ->dueOn(now()->addDays(3))
        ->create(['title' => 'Renew the passport', 'content' => 'Find out what I need to bring.']);
}

it('returns the text after the last search with each cited page once', function () {
    $draft = solutionFinder(new FakeAnthropicTransport(200, searchAnswer(searchedContent())))
        ->findSolutionFor(taskOfUserWithKey());

    expect($draft->content)->toBe('Book an appointment online. The office opens at 8 am.')
        ->and($draft->sources)->toBe([['title' => 'Registry office', 'url' => 'https://example.org/office']]);
});

it('lists the searched pages the answer names when Claude attached no citations', function () {
    $content = [
        ['type' => 'server_tool_use', 'id' => 'srvtoolu_1', 'name' => 'web_search', 'input' => ['query' => 'passport']],
        ['type' => 'web_search_tool_result', 'tool_use_id' => 'srvtoolu_1', 'content' => [
            ['type' => 'web_search_result', 'url' => 'https://www.example.org/office/', 'title' => 'Registry office', 'encrypted_content' => 'abc', 'page_age' => null],
            ['type' => 'web_search_result', 'url' => 'https://example.com/unrelated', 'title' => 'Not used', 'encrypted_content' => 'abc', 'page_age' => null],
        ]],
        ['type' => 'text', 'text' => 'Book an appointment at example.org/office before Friday.'],
    ];

    $draft = solutionFinder(new FakeAnthropicTransport(200, searchAnswer($content)))->findSolutionFor(taskOfUserWithKey());

    expect($draft->sources)->toBe([['title' => 'Registry office', 'url' => 'https://www.example.org/office/']]);
});

it('asks Claude with the web search tool, the key of the owner and the entry', function () {
    $transport = new FakeAnthropicTransport(200, searchAnswer(searchedContent()));

    solutionFinder($transport)->findSolutionFor(taskOfUserWithKey());

    $body = $transport->sentBody();

    expect($transport->requests[0]->getHeaderLine('Authorization'))->toBe('Bearer sk-ant-api03-user_key-0123456789abcdef')
        ->and($body['model'])->toBe('claude-opus-5-5')
        ->and($body['tools'])->toBe([['type' => 'web_search_20260318', 'name' => 'web_search', 'max_uses' => 5]])
        ->and($body['fallbacks'])->toBe('default')
        ->and($body['messages'][0]['content'])
        ->toContain('<entry kind="task">')
        ->toContain('<title>Renew the passport</title>')
        ->toContain('<due_date>'.now()->addDays(3)->toDateString().'</due_date>');
});

it('sends a note as a note, without a due date', function () {
    $transport = new FakeAnthropicTransport(200, searchAnswer(searchedContent()));
    $note = Note::factory()
        ->for(User::factory()->create(['claude_api_key' => 'sk-ant-api03-user_key-0123456789abcdef']))
        ->create(['title' => 'Gift for Oma']);

    solutionFinder($transport)->findSolutionFor($note);

    expect($transport->sentBody()['messages'][0]['content'])
        ->toContain('<entry kind="note">')
        ->toContain('<title>Gift for Oma</title>')
        ->not->toContain('<due_date>');
});

it('resumes a paused search by sending the answer so far back', function () {
    $paused = array_slice(searchedContent(), 0, 3);
    $transport = new FakeAnthropicTransport(200, searchAnswer($paused, 'pause_turn'), [searchAnswer(searchedContent())]);

    $draft = solutionFinder($transport)->findSolutionFor(taskOfUserWithKey());

    $secondBody = json_decode((string) $transport->requests[1]->getBody(), true);

    expect($transport->requests)->toHaveCount(2)
        ->and($secondBody['messages'])->toHaveCount(2)
        ->and($secondBody['messages'][1]['role'])->toBe('assistant')
        ->and($secondBody['messages'][1]['content'][1]['type'])->toBe('server_tool_use')
        ->and($secondBody['messages'][1]['content'][2]['content'][0]['encrypted_content'])->toBe('abc')
        ->and($draft->content)->toContain('The office opens at 8 am.');
});

it('fails when the owner has no API key', function () {
    $transport = new FakeAnthropicTransport(200, searchAnswer(searchedContent()));

    expect(fn () => solutionFinder($transport)->findSolutionFor(Note::factory()->create()))
        ->toThrow(SolutionSearchFailedException::class);
    expect($transport->requests)->toBe([]);
});

it('fails when Claude declines or stops early', function (string $stopReason) {
    $transport = new FakeAnthropicTransport(200, searchAnswer(searchedContent(), $stopReason));

    expect(fn () => solutionFinder($transport)->findSolutionFor(taskOfUserWithKey()))
        ->toThrow(SolutionSearchFailedException::class);
})->with(['refusal', 'max_tokens']);

it('fails when the answer holds no text after the search', function () {
    $transport = new FakeAnthropicTransport(200, searchAnswer(array_slice(searchedContent(), 0, 3)));

    expect(fn () => solutionFinder($transport)->findSolutionFor(taskOfUserWithKey()))
        ->toThrow(SolutionSearchFailedException::class);
});

it('fails when the API answers with an error', function () {
    $transport = new FakeAnthropicTransport(401, ['type' => 'error', 'error' => ['type' => 'authentication_error', 'message' => 'invalid x-api-key']]);

    expect(fn () => solutionFinder($transport)->findSolutionFor(taskOfUserWithKey()))
        ->toThrow(SolutionSearchFailedException::class);
});

it('sends the entry, the solution and the chat so far with a follow-up, at a smaller budget', function () {
    $transport = new FakeAnthropicTransport(200, searchAnswer([['type' => 'text', 'text' => 'Ask your insurer.']]));
    $solution = taskOfUserWithKey()->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Bring a photo.']);
    $solution->messages()->createMany([
        ['role' => SolutionMessageRoleEnum::User, 'content' => 'Which size?'],
        ['role' => SolutionMessageRoleEnum::Assistant, 'content' => '35 by 45 mm.'],
        ['role' => SolutionMessageRoleEnum::User, 'content' => 'A failed one'],
        ['role' => SolutionMessageRoleEnum::Assistant, 'status' => SolutionStatusEnum::Failed],
        ['role' => SolutionMessageRoleEnum::User, 'content' => 'And the price?'],
        ['role' => SolutionMessageRoleEnum::Assistant, 'status' => SolutionStatusEnum::Searching],
    ]);

    $draft = solutionFinder($transport)->answerFollowUp($solution);
    $body = $transport->sentBody();

    expect($draft->content)->toBe('Ask your insurer.')
        ->and(array_column($body['messages'], 'role'))->toBe(['user', 'assistant', 'user', 'assistant', 'user', 'user'])
        ->and($body['messages'][0]['content'])->toContain('Renew the passport')
        ->and($body['messages'][1]['content'])->toBe('Bring a photo.')
        ->and($body['messages'][5]['content'])->toBe('And the price?')
        ->and($body['output_config']['effort'])->toBe('low')
        ->and($body['tools'][0]['max_uses'])->toBe(2)
        ->and($body['max_tokens'])->toBe(4000)
        ->and($body['cache_control'])->toBe(['type' => 'ephemeral']);
});
