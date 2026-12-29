<?php

use App\Data\EntryText;
use App\Models\Note;
use App\Services\Voice\PlainNoteInterpreter;
use Carbon\CarbonImmutable;

it('uses the transcript as the text and its first words as the title, in the language the user picked', function () {
    $transcript = 'Call the dentist about the invoice because it lists one treatment twice.';

    $draft = (new PlainNoteInterpreter)->interpretTranscript($transcript, CarbonImmutable::parse('2026-12-15'), 'de');

    expect($draft->texts)->toHaveKeys(['de'])->toHaveCount(1)
        ->and($draft->texts['de']->title)->toBe('Call the dentist about the invoice because it…')
        ->and($draft->texts['de']->content)->toBe($transcript)
        ->and($draft->dueDate)->toBeNull()
        ->and($draft->isAiWritten)->toBeFalse();
});

it('keeps a short transcript as the whole title', function () {
    $draft = (new PlainNoteInterpreter)->interpretTranscript('Buy milk.', CarbonImmutable::parse('2026-12-15'), 'de');

    expect($draft->texts['de']->title)->toBe('Buy milk.');
});

it('never writes more than a note can hold', function () {
    $transcript = str_repeat('Donaudampfschifffahrtsgesellschaftskapitänsmützenabzeichen ', 200);

    $draft = (new PlainNoteInterpreter)->interpretTranscript($transcript, CarbonImmutable::parse('2026-12-15'), 'de');

    expect(mb_strlen($draft->texts['de']->title))->toBeLessThanOrEqual(Note::TITLE_MAX_LENGTH)
        ->and(mb_strlen($draft->texts['de']->content))->toBeLessThanOrEqual(Note::CONTENT_MAX_LENGTH);
});

it('cannot translate', function () {
    expect((new PlainNoteInterpreter)->translateText(new EntryText('Buy milk', 'Buy milk.')))->toBeNull();
});
