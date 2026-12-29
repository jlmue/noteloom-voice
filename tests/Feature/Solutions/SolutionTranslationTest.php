<?php

use App\Data\ContentTranslation;
use App\Data\SolutionDraft;
use App\Enums\SolutionMessageRoleEnum;
use App\Enums\SolutionStatusEnum;
use App\Jobs\TranslateSolutionContentJob;
use App\Models\Note;
use App\Models\Solution;
use App\Models\SolutionMessage;
use App\Models\User;
use Illuminate\Support\Facades\Queue;

/**
 * A German text in every language, as Claude translates it.
 */
function officeTranslation(string $german = 'Das Amt anrufen.'): ContentTranslation
{
    return new ContentTranslation('de', ['en' => 'Call the office.', 'de' => $german, 'ru' => 'Позвонить в ведомство.']);
}

/**
 * The solutions of a note as the page in the given language loads them.
 *
 * @return array<int, array<string, mixed>>
 */
function solutionsShownIn(Note $note, string $locale): array
{
    return test()->actingAs($note->user)
        ->from(route('notes.index', ['locale' => $locale]))
        ->getJson(route('notes.solutions.index', $note))
        ->assertOk()
        ->json('data');
}

it('translates a found solution and shows it in the picked language', function () {
    findSolutionAs(new SolutionDraft('Das Amt anrufen.', []));
    $interpreter = translateSolutionsAs(officeTranslation('Vom Modell umgeschrieben.'));
    $note = Note::factory()->for(User::factory()->withClaudeApiKey())->create();

    $this->actingAs($note->user)->postJson(route('notes.solutions.store', $note))->assertAccepted();

    expect($interpreter->translatedContents)->toBe(['Das Amt anrufen.'])
        ->and($note->solutions()->sole())
        ->content->toBe('Das Amt anrufen.')
        ->locale->toBe('de')
        ->translations->toBe(['en' => 'Call the office.', 'ru' => 'Позвонить в ведомство.'])
        ->and(solutionsShownIn($note, 'en')[0]['content'])->toBe('Call the office.')
        ->and(solutionsShownIn($note, 'ru')[0]['content'])->toBe('Позвонить в ведомство.')
        ->and(solutionsShownIn($note, 'de')[0]['content'])->toBe('Das Amt anrufen.');
});

it('translates the question and the answer of a follow-up', function () {
    findSolutionAs(new SolutionDraft('Das Amt anrufen.', []));
    $interpreter = translateSolutionsAs(officeTranslation());
    $note = Note::factory()->for(User::factory()->withClaudeApiKey())->create();
    $solution = $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Das Amt anrufen.', 'locale' => 'de', 'translations' => []]);

    $this->actingAs($note->user)->postJson(route('solutions.messages.store', $solution), ['content' => 'Wann hat es offen?'])->assertAccepted();

    expect($interpreter->translatedContents)->toEqualCanonicalizing(['Wann hat es offen?', 'Das Amt anrufen.'])
        ->and($solution->messages()->pluck('locale')->all())->toBe(['de', 'de'])
        ->and(solutionsShownIn($note, 'en')[0]['messages'][0]['content'])->toBe('Call the office.');
});

it('shows the original while a language is missing, and translates nothing without an API key', function () {
    Queue::fake();
    $note = Note::factory()->create();
    $solution = $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Das Amt anrufen.']);

    $this->artisan('solutions:translate-missing')->expectsOutput('Queued 0 translations.');

    expect(solutionsShownIn($note, 'en')[0]['content'])->toBe('Das Amt anrufen.')
        ->and($solution->fresh()->isTranslated())->toBeFalse();
    Queue::assertNotPushed(TranslateSolutionContentJob::class);
});

it('queues a translation for every finished solution and message that has only its own language', function () {
    Queue::fake();
    $note = Note::factory()->for(User::factory()->withClaudeApiKey())->create();
    $missing = $note->solutions()->create(['status' => SolutionStatusEnum::Found, 'content' => 'Das Amt anrufen.']);
    $missing->messages()->create(['role' => SolutionMessageRoleEnum::User, 'content' => 'Wann?']);
    $missing->messages()->create(['role' => SolutionMessageRoleEnum::Assistant, 'status' => SolutionStatusEnum::Searching]);
    $translated = Note::factory()->for($note->user)->create()->solutions()
        ->create(['status' => SolutionStatusEnum::Found, 'content' => 'Fertig.', 'locale' => 'de', 'translations' => []]);

    $this->artisan('solutions:translate-missing')->expectsOutput('Queued 2 translations.')->assertSuccessful();

    Queue::assertPushed(TranslateSolutionContentJob::class, fn (TranslateSolutionContentJob $job) => $job->text->is($missing));
    Queue::assertPushed(TranslateSolutionContentJob::class, fn (TranslateSolutionContentJob $job) => $job->text instanceof SolutionMessage);
    Queue::assertNotPushed(TranslateSolutionContentJob::class, fn (TranslateSolutionContentJob $job) => $job->text instanceof Solution && $job->text->is($translated));
});
