<?php

use App\Actions\Translations\TranslateEntryAction;
use App\Data\EntryText;
use App\Data\NoteDraft;
use App\Exceptions\NoteInterpretationFailedException;
use App\Jobs\TranslateEntryJob;
use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;

/**
 * The note about the offer in both languages of the app.
 *
 * @return array<string, EntryText>
 */
function offerTexts(): array
{
    return [
        'en' => new EntryText('Offer for Ms Schneider', 'Send the offer to Ms Schneider.'),
        'de' => new EntryText('Angebot an Frau Schneider', 'Angebot an Frau Schneider schicken.'),
        'ru' => new EntryText('Предложение для госпожи Шнайдер', 'Отправить предложение госпоже Шнайдер.'),
    ];
}

/**
 * The note about the offer in every language, as the entry factories fill it.
 *
 * @return array<string, array{title: string, content: string}>
 */
function offerAttributes(): array
{
    return array_map(fn (EntryText $text): array => $text->toAttributes(), offerTexts());
}

/**
 * @return array<string, mixed>
 */
function germanNotePayload(): array
{
    return ['title' => 'Angebot an Frau Schneider', 'content' => 'Angebot an Frau Schneider schicken.', 'is_important' => false];
}

/**
 * The factories write other languages too; this leaves the entry only its German text.
 */
function germanOnly(Note $note): Note
{
    $note->deleteTranslations(['en', 'ru']);

    return $note;
}

/**
 * The title of the first note on the notes page in the given language.
 */
function noteTitleShownIn(User $user, string $locale): string
{
    $title = '';

    test()->actingAs($user)->get(route('notes.index', ['locale' => $locale]))
        ->assertInertia(function (AssertableInertia $page) use (&$title) {
            $title = $page->toArray()['props']['entries']['data'][0]['title'];
        });

    return $title;
}

describe('recordings', function () {
    it('saves a spoken note in every language, so switching the language shows another one', function () {
        $user = User::factory()->withClaudeApiKey()->create();
        hearRecordingAs('Send the offer to Ms Schneider.');
        interpretRecordingAs(new NoteDraft(offerTexts(), null, isAiWritten: true));
        Queue::fake([TranslateEntryJob::class]);

        uploadRecording($user)->assertAccepted();

        expect($user->notes()->sole()->getTranslationsArray())->toEqual([
            'en' => ['title' => 'Offer for Ms Schneider', 'content' => 'Send the offer to Ms Schneider.'],
            'de' => ['title' => 'Angebot an Frau Schneider', 'content' => 'Angebot an Frau Schneider schicken.'],
            'ru' => ['title' => 'Предложение для госпожи Шнайдер', 'content' => 'Отправить предложение госпоже Шнайдер.'],
        ])
            ->and(noteTitleShownIn($user, 'en'))->toBe('Offer for Ms Schneider')
            ->and(noteTitleShownIn($user, 'de'))->toBe('Angebot an Frau Schneider')
            ->and(noteTitleShownIn($user, 'ru'))->toBe('Предложение для госпожи Шнайдер');
        // Every language came with the write-up: nothing is left to translate.
        Queue::assertNotPushed(TranslateEntryJob::class);
    });

    it('saves the transcript in the language picked while recording when there is no API key', function () {
        $user = User::factory()->create();
        hearRecordingAs('Angebot an Frau Schneider schicken.');
        $interpreter = interpretRecordingAs(new NoteDraft(['de' => new EntryText('Angebot', 'Angebot an Frau Schneider schicken.')], null, isAiWritten: false));

        $this->from(route('notes.index', ['locale' => 'de']));
        uploadRecording($user)->assertAccepted();

        expect($interpreter->receivedLocale)->toBe('de')
            ->and($user->recordings()->sole()->locale)->toBe('de')
            ->and(array_keys($user->notes()->sole()->getTranslationsArray()))->toBe(['de'])
            // A language the note lacks shows the one it has.
            ->and(noteTitleShownIn($user, 'en'))->toBe('Angebot')
            ->and($interpreter->translatedTexts)->toBe([]);
    });

    it('lets Claude translate the transcript later when the write-up failed', function () {
        $user = User::factory()->withClaudeApiKey()->create();
        hearRecordingAs('Send the offer to Ms Schneider.');
        interpretAndTranslateAs(writeUpFailure(), offerTexts(), writtenLocale: 'en');

        uploadRecording($user)->assertAccepted();

        expect(array_keys($user->notes()->sole()->getTranslationsArray()))->toEqualCanonicalizing(['en', 'de', 'ru'])
            ->and($user->notes()->sole()->translate('de')->title)->toBe('Angebot an Frau Schneider');
    });
});

describe('typed entries', function () {
    it('lets Claude write a typed note in the other languages', function () {
        $user = User::factory()->withClaudeApiKey()->create();
        $interpreter = interpretAndTranslateAs(writeUpFailure(), offerTexts());

        $this->actingAs($user)->from(route('notes.index', ['locale' => 'de']))
            ->post(route('notes.store'), germanNotePayload())
            ->assertSessionHasNoErrors();

        expect($interpreter->translatedTexts)->toHaveCount(1)
            ->and($interpreter->translatedTexts[0]->title)->toBe('Angebot an Frau Schneider')
            ->and(noteTitleShownIn($user, 'en'))->toBe('Offer for Ms Schneider')
            ->and(noteTitleShownIn($user, 'de'))->toBe('Angebot an Frau Schneider');
    });

    it('keeps a typed task in the language it was written in when there is no API key', function () {
        $user = User::factory()->create();
        Queue::fake([TranslateEntryJob::class]);

        $this->actingAs($user)->from(route('tasks.index', ['locale' => 'de']))
            ->post(route('tasks.store'), germanNotePayload())
            ->assertSessionHasNoErrors();

        expect(array_keys($user->tasks()->sole()->getTranslationsArray()))->toBe(['de']);
        Queue::assertNotPushed(TranslateEntryJob::class);
    });

    it('replaces the other languages when the text is edited', function () {
        $user = User::factory()->withClaudeApiKey()->create();
        $note = Note::factory()->for($user)->create(offerAttributes());
        $interpreter = interpretAndTranslateAs(writeUpFailure(), [
            'en' => new EntryText('Offer for Mr Weber', 'Send the offer to Mr Weber.'),
            'de' => new EntryText('Angebot an Herrn Weber', 'Angebot an Herrn Weber schicken.'),
            'ru' => new EntryText('Предложение для господина Вебера', 'Отправить предложение господину Веберу.'),
        ]);

        $this->actingAs($user)->from(route('notes.index', ['locale' => 'de']))
            ->put(route('notes.update', $note), ['title' => 'Angebot an Herrn Weber', 'content' => 'Angebot an Herrn Weber schicken.', 'is_important' => false])
            ->assertSessionHasNoErrors();

        expect($interpreter->translatedTexts[0]->title)->toBe('Angebot an Herrn Weber')
            ->and($note->fresh()->translate('en')->title)->toBe('Offer for Mr Weber');
    });

    it('drops the out-of-date languages when the text is edited without an API key', function () {
        $note = Note::factory()->create(offerAttributes());

        $this->actingAs($note->user)->from(route('notes.index', ['locale' => 'de']))
            ->put(route('notes.update', $note), ['title' => 'Angebot an Herrn Weber', 'content' => 'Angebot an Herrn Weber schicken.', 'is_important' => false]);

        expect(array_keys($note->fresh()->getTranslationsArray()))->toBe(['de'])
            ->and(noteTitleShownIn($note->user, 'en'))->toBe('Angebot an Herrn Weber');
    });

    it('keeps every language and asks Claude nothing when only the important mark changes', function () {
        $user = User::factory()->withClaudeApiKey()->create();
        $note = germanOnly(Note::factory()->for($user)->create(['de' => offerTexts()['de']->toAttributes()]));
        $interpreter = interpretAndTranslateAs(writeUpFailure(), offerTexts());

        // The English page shows the German text, which is sent back unchanged.
        $this->actingAs($user)->from(route('notes.index', ['locale' => 'en']))
            ->put(route('notes.update', $note), [...germanNotePayload(), 'is_important' => true]);

        expect($note->fresh())
            ->is_important->toBeTrue()
            ->getTranslationsArray()->toBe(['de' => offerTexts()['de']->toAttributes()])
            ->and($interpreter->translatedTexts)->toBe([]);
    });
});

it('never changes the language the user wrote in, even when Claude rewrites it', function () {
    $user = User::factory()->withClaudeApiKey()->create();
    $note = germanOnly(Note::factory()->for($user)->create(['de' => offerTexts()['de']->toAttributes()]));
    interpretAndTranslateAs(writeUpFailure(), [...offerTexts(), 'de' => new EntryText('Angebot schicken', 'Angebot senden.')]);

    app(TranslateEntryAction::class)->translateEntry($note, 'de', offerTexts()['de']);

    expect($note->fresh()->getTranslationsArray())->toEqual(offerAttributes());
});

it('keeps a text typed in another language under that language and translates the page language', function () {
    $user = User::factory()->withClaudeApiKey()->create();
    $typed = new EntryText('Домен компании', 'Продлите домен компании на два года.');
    $note = germanOnly(Note::factory()->for($user)->create(['de' => $typed->toAttributes()]));
    interpretAndTranslateAs(writeUpFailure(), [
        'en' => new EntryText('Company domain', 'Renew the company domain for two years.'),
        'de' => new EntryText('Firmendomain', 'Verlängern Sie die Firmendomain um zwei Jahre.'),
        'ru' => new EntryText('Домен', 'Продлить домен на два года.'),
    ], writtenLocale: 'ru');

    app(TranslateEntryAction::class)->translateEntry($note, 'de', $typed);

    expect($note->fresh()->getTranslationsArray())
        ->ru->toBe($typed->toAttributes())
        ->de->toBe(['title' => 'Firmendomain', 'content' => 'Verlängern Sie die Firmendomain um zwei Jahre.'])
        ->en->toBe(['title' => 'Company domain', 'content' => 'Renew the company domain for two years.']);
});

it('keeps the text of a queued translation encrypted', function () {
    config(['queue.default' => 'database']);
    $note = Note::factory()->create();

    TranslateEntryJob::dispatch($note, 'de', new EntryText('Geheimes Angebot', 'Angebot an Frau Schneider schicken.'));

    expect(DB::table('jobs')->sole()->payload)->not->toContain('Frau Schneider')->not->toContain('Geheimes');
});

it('lets a newer edit win over a translation that was still being written', function () {
    $user = User::factory()->withClaudeApiKey()->create();
    $note = germanOnly(Note::factory()->for($user)->create(['de' => ['title' => 'Neu', 'content' => 'Neuer Text.']]));
    interpretAndTranslateAs(writeUpFailure(), offerTexts());

    app(TranslateEntryAction::class)->translateEntry($note, 'de', new EntryText('Alt', 'Alter Text.'));

    expect($note->fresh()->getTranslationsArray())->toBe(['de' => ['title' => 'Neu', 'content' => 'Neuer Text.']]);
});

it('keeps the language it has when the translation fails', function () {
    $user = User::factory()->withClaudeApiKey()->create();
    interpretAndTranslateAs(writeUpFailure(), NoteInterpretationFailedException::becauseAnswerWasUnusable());

    $note = germanOnly(Note::factory()->for($user)->create(['de' => offerTexts()['de']->toAttributes()]));

    expect(fn () => app(TranslateEntryAction::class)->translateEntry($note, 'de', offerTexts()['de']))
        ->toThrow(NoteInterpretationFailedException::class)
        ->and(array_keys($note->fresh()->getTranslationsArray()))->toBe(['de']);
});

it('keeps every language when a note becomes a task and back', function () {
    $note = Note::factory()->create(offerAttributes());

    $this->actingAs($note->user)->post(route('notes.task.store', $note));
    $task = $note->user->tasks()->sole();
    $this->actingAs($note->user)->post(route('tasks.note.store', $task));

    expect($task->getTranslationsArray())->toHaveKeys(['en', 'de', 'ru'])
        ->and($note->user->notes()->sole()->translate('de')->title)->toBe('Angebot an Frau Schneider');
});

it('finds an entry by its text in any language', function () {
    $user = User::factory()->create();
    Task::factory()->for($user)->create(offerAttributes());

    $this->actingAs($user)->get(route('tasks.index', ['locale' => 'en', 'search' => 'Frau Schneider']))
        ->assertInertia(fn (AssertableInertia $page) => $page->has('entries.data', 1)->where('entries.data.0.title', 'Offer for Ms Schneider'));
});

it('queues a translation for every entry that lacks a language, only for users with an API key', function () {
    $user = User::factory()->withClaudeApiKey()->create();
    Note::factory()->for($user)->create(['en' => offerTexts()['en']->toAttributes()]);
    $archived = Task::factory()->for($user)->create(['en' => offerTexts()['en']->toAttributes()]);
    $archived->delete();
    Note::factory()->for($user)->create(offerAttributes());
    Note::factory()->create(['en' => offerTexts()['en']->toAttributes()]);
    Queue::fake([TranslateEntryJob::class]);

    $this->artisan('entries:translate-missing')->expectsOutput('Queued 2 translations.')->assertSuccessful();

    Queue::assertPushed(TranslateEntryJob::class, 2);
});

/**
 * Recordings are not part of these tests: a draft that is never asked for.
 */
function writeUpFailure(): NoteInterpretationFailedException
{
    return NoteInterpretationFailedException::becauseAnswerWasUnusable();
}
