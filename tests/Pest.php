<?php

use App\Contracts\NoteInterpreterFactoryInterface;
use App\Contracts\SolutionFinderInterface;
use App\Contracts\SpeechTranscriberInterface;
use App\Data\ContentTranslation;
use App\Data\EntryText;
use App\Data\NoteDraft;
use App\Data\SolutionDraft;
use App\Exceptions\NoteInterpretationFailedException;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Fakes\FakeNoteInterpreter;
use Tests\Fakes\FakeNoteInterpreterFactory;
use Tests\Fakes\FakeSolutionFinder;
use Tests\Fakes\FakeSpeechTranscriber;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Let the next recording be "heard" as the given transcript, or fail with the given exception.
 */
function hearRecordingAs(string|Throwable $transcript): void
{
    app()->instance(SpeechTranscriberInterface::class, new FakeSpeechTranscriber($transcript));
}

/**
 * Let the interpreter answer with the given draft, or fail with the given exception.
 */
function interpretRecordingAs(NoteDraft|Throwable $draft): FakeNoteInterpreter
{
    return interpretAndTranslateAs($draft, []);
}

/**
 * Let the interpreter answer with the given draft and translate typed notes into the given texts,
 * saying they were written in $writtenLocale.
 *
 * @param  array<string, EntryText>|Throwable  $translations
 */
function interpretAndTranslateAs(NoteDraft|Throwable $draft, array|Throwable $translations, string $writtenLocale = 'de'): FakeNoteInterpreter
{
    $interpreter = new FakeNoteInterpreter($draft, $translations, $writtenLocale);

    app()->instance(NoteInterpreterFactoryInterface::class, new FakeNoteInterpreterFactory($interpreter));

    return $interpreter;
}

/**
 * Upload a recording as the given user. Tests run the queue at once, so the
 * recording is processed when this returns.
 *
 * @param  array<string, mixed>  $overrides
 * @return TestResponse<Response>
 */
function uploadRecording(User $user, array $overrides = []): TestResponse
{
    Storage::fake('local');

    return test()->actingAs($user)->postJson(route('recordings.store'), [
        'audio' => UploadedFile::fake()->create('note.webm', 24, 'video/webm'),
        'recorded_on' => now()->toDateString(),
        ...$overrides,
    ]);
}

/**
 * Let a web search for a solution answer with the given draft, or fail with the given exception.
 * A found text is not translated unless translateSolutionsAs() says how.
 */
function findSolutionAs(SolutionDraft|Throwable $draft): FakeSolutionFinder
{
    $finder = new FakeSolutionFinder($draft);

    app()->instance(SolutionFinderInterface::class, $finder);
    translateSolutionsAs(null);

    return $finder;
}

/**
 * Let Claude translate every solution and chat message into the given languages; null leaves them untranslated.
 */
function translateSolutionsAs(?ContentTranslation $translation): FakeNoteInterpreter
{
    $interpreter = new FakeNoteInterpreter(NoteInterpretationFailedException::becauseAnswerWasUnusable());
    $interpreter->contentTranslation = $translation;

    app()->instance(NoteInterpreterFactoryInterface::class, new FakeNoteInterpreterFactory($interpreter));

    return $interpreter;
}

/**
 * A moment given in UTC, on the clock of the application's time zone - the form a stored time has.
 */
function utcMoment(string $time): CarbonImmutable
{
    return CarbonImmutable::parse($time, 'UTC')->setTimezone(config()->string('app.timezone'));
}
