<?php

use App\Services\Voice\EntryLanguages;
use App\Services\Voice\NoteDraftPrompt;
use Carbon\CarbonImmutable;

it('tells Claude which spoken commands the app handles itself', function () {
    $prompt = new NoteDraftPrompt(['important', 'wichtig', 'add this as a task'], entryLanguages());

    expect($prompt->systemPrompt())->toContain('"important", "wichtig", "add this as a task"');
});

it('gives Claude the day of the recording and the transcript', function () {
    $message = (new NoteDraftPrompt([], entryLanguages()))->userMessage('Fälligkeit ist morgen.', CarbonImmutable::parse('2026-12-15'));

    expect($message)
        ->toContain('Today is Tuesday, 2026-12-15.')
        ->toContain("<transcript>\nFälligkeit ist morgen.\n</transcript>");
});

function entryLanguages(): EntryLanguages
{
    return new EntryLanguages(['en' => 'English', 'de' => 'Deutsch']);
}

it('asks for a title and content in every language and lets the due date be left out', function () {
    $schema = (new NoteDraftPrompt([], entryLanguages()))->answerSchema();

    expect($schema['required'])->toBe(['texts'])
        ->and($schema['properties'])->toHaveKeys(['texts', 'due_date'])
        ->and($schema['additionalProperties'])->toBeFalse()
        ->and($schema['properties']['texts']['required'])->toBe(['en', 'de'])
        ->and($schema['properties']['texts']['properties']['de']['required'])->toBe(['title', 'content']);
});

it('tells Claude to write the note in every language of the app', function () {
    expect((new NoteDraftPrompt([], entryLanguages()))->systemPrompt())
        ->toContain('en (English), de (Deutsch)')
        ->toContain('in any language');
});
