<?php

use App\Data\EntryText;
use App\Data\NoteDraft;
use App\Exceptions\NoteInterpretationFailedException;
use App\Exceptions\NothingHeardException;
use App\Exceptions\TranscriptionFailedException;
use App\Jobs\ProcessRecordingJob;
use App\Models\Note;
use App\Models\Recording;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

function writtenDraft(?string $dueDate = null): NoteDraft
{
    return new NoteDraft(
        texts: [
            'en' => new EntryText('Offer for Ms Schneider', 'Send the offer for the new project to Ms Schneider.'),
            'de' => new EntryText('Angebot an Frau Schneider', 'Angebot für das neue Projekt an Frau Schneider schicken.'),
        ],
        dueDate: $dueDate === null ? null : CarbonImmutable::parse($dueDate),
        isAiWritten: true,
    );
}

it('sends guests to the login page', function () {
    $this->post(route('recordings.store'))->assertRedirect(route('login'));
    $this->postJson(route('recordings.store'))->assertUnauthorized();
});

it('saves a spoken note', function () {
    $user = User::factory()->create();
    hearRecordingAs('Send the offer for the new project to Ms Schneider.');
    interpretRecordingAs(writtenDraft());

    uploadRecording($user)
        ->assertAccepted()
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.message', 'Note saved.')
        ->assertJsonPath('data.needs_attention', false)
        ->assertJsonPath('data.kind', 'note')
        ->assertJsonPath('data.entry.title', 'Offer for Ms Schneider')
        ->assertJsonMissingPath('data.entry.due_date');

    $note = $user->notes()->sole();

    expect($note->title)->toBe('Offer for Ms Schneider')
        ->and($note->content)->toBe('Send the offer for the new project to Ms Schneider.')
        ->and($note->is_important)->toBeFalse()
        ->and($user->tasks()->count())->toBe(0)
        ->and($user->recordings()->sole()->entry->is($note))->toBeTrue();
});

it('marks the note as important when a keyword was spoken', function (string $transcript) {
    $user = User::factory()->create();
    hearRecordingAs($transcript);
    interpretRecordingAs(writtenDraft());

    uploadRecording($user);

    expect($user->notes()->sole()->is_important)->toBeTrue();
})->with([
    'This is important. Send the offer to Ms Schneider.',
    'Das ist wichtig. Angebot an Frau Schneider schicken.',
    'Send the offer to Ms Schneider, high priority.',
]);

it('saves a task when the word task or Aufgabe was spoken', function (string $transcript) {
    $user = User::factory()->create();
    hearRecordingAs($transcript);
    interpretRecordingAs(writtenDraft());

    uploadRecording($user)
        ->assertJsonPath('data.kind', 'task')
        ->assertJsonPath('data.entry.due_date', null)
        ->assertJsonPath('data.message', 'Task added.');

    $task = $user->tasks()->sole();

    expect($task)
        ->title->toBe('Offer for Ms Schneider')
        ->due_date->toBeNull()
        ->completed_at->toBeNull()
        ->and($user->notes()->count())->toBe(0)
        ->and($user->recordings()->sole()->entry->is($task))->toBeTrue();
})->with([
    'Send the offer to Ms Schneider. Add this as a task.',
    'Task: send the offer to Ms Schneider.',
    'Aufgabe, Angebot an Frau Schneider schicken.',
]);

it('saves a task with its due date when a due date was spoken', function () {
    $user = User::factory()->create();
    hearRecordingAs('Angebot an Frau Schneider schicken. Fälligkeit ist morgen.');
    interpretRecordingAs(writtenDraft(dueDate: '2026-12-16'));

    uploadRecording($user)
        ->assertJsonPath('data.kind', 'task')
        ->assertJsonPath('data.entry.due_date', '2026-12-16');

    expect($user->tasks()->sole()->due_date->toDateString())->toBe('2026-12-16')
        ->and($user->notes()->count())->toBe(0);
});

it('combines important, task and due date from one recording', function () {
    $user = User::factory()->create();
    hearRecordingAs('This is important. Send the offer. Add this as a task. The due date is next Friday.');
    interpretRecordingAs(writtenDraft(dueDate: '2026-12-18'));

    uploadRecording($user);

    expect($user->tasks()->sole())
        ->is_important->toBeTrue()
        ->due_date->toDateString()->toBe('2026-12-18');
});

it('resolves due dates against the day on the device of the user', function () {
    hearRecordingAs('Send the offer tomorrow.');
    $interpreter = interpretRecordingAs(writtenDraft());

    uploadRecording(User::factory()->create(), ['recorded_on' => now()->addDay()->toDateString()]);

    expect($interpreter->receivedToday?->toDateString())->toBe(now()->addDay()->toDateString());
});

it('tells the browser which note or task the recording became', function (string $transcript, string $kind) {
    $user = User::factory()->create();
    // A task that already has the ID the new note will get: the kind tells them apart.
    Task::factory()->for($user)->create();
    hearRecordingAs($transcript);

    $recordingId = uploadRecording($user)->json('data.id');
    $entry = $kind === 'task' ? $user->tasks()->latest('id')->first() : $user->notes()->sole();

    $this->getJson(route('recordings.show', $recordingId))
        ->assertOk()
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.expected_kind', $kind)
        ->assertJsonPath('data.kind', $kind)
        ->assertJsonPath('data.entry.id', $entry->id)
        ->assertJsonPath('data.entry.title', $entry->title);
})->with([
    'a note' => ['Buy milk.', 'note'],
    'a task' => ['Task: buy milk.', 'task'],
]);

it('knows whether a note or a task is coming before Claude has written it', function (string $transcript, string $kind) {
    $user = User::factory()->create();
    hearRecordingAs($transcript);
    // The write-up breaks off, so the recording is left as it was while Claude wrote.
    interpretRecordingAs(new RuntimeException('Claude is still writing.'));

    try {
        uploadRecording($user);
    } catch (RuntimeException) {
        // The test queue runs the job inside the request, so its failure surfaces here.
    }

    $this->getJson(route('recordings.show', $user->recordings()->sole()))
        ->assertJsonPath('data.expected_kind', $kind)
        ->assertJsonPath('data.kind', null);
})->with([
    'a note' => ['Buy milk.', 'note'],
    'a task' => ['Aufgabe: Milch kaufen.', 'task'],
]);

it('expects a note but saves a task when Claude finds a spoken due date', function () {
    $user = User::factory()->create();
    hearRecordingAs('Send the offer by Friday.');
    interpretRecordingAs(writtenDraft(dueDate: '2026-12-18'));

    uploadRecording($user)
        ->assertJsonPath('data.expected_kind', 'note')
        ->assertJsonPath('data.kind', 'task')
        ->assertJsonPath('data.entry.due_date', '2026-12-18');
});

it('answers without an entry once the note of a recording is deleted', function () {
    $user = User::factory()->create();
    hearRecordingAs('Buy milk.');
    $recordingId = uploadRecording($user)->json('data.id');

    $user->notes()->sole()->delete();

    $this->getJson(route('recordings.show', $recordingId))
        ->assertOk()
        ->assertJsonPath('data.kind', null)
        ->assertJsonPath('data.entry', null);
});

it('hands the recording to the queue and answers at once', function () {
    Queue::fake();
    $user = User::factory()->create();

    uploadRecording($user)
        ->assertAccepted()
        ->assertJsonPath('data.status', 'processing')
        ->assertJsonPath('data.expected_kind', null)
        ->assertJsonPath('data.kind', null)
        ->assertJsonPath('data.entry', null);

    Queue::assertPushed(ProcessRecordingJob::class);
    Storage::disk('local')->assertExists($user->recordings()->sole()->path);
    expect(Note::query()->count() + Task::query()->count())->toBe(0);
});

it('deletes the audio once the recording is processed', function () {
    $user = User::factory()->create();
    hearRecordingAs('Buy milk.');

    uploadRecording($user);

    Storage::disk('local')->assertMissing($user->recordings()->sole()->path);
});

it('does not show a recording to someone else', function () {
    hearRecordingAs('Buy milk.');
    $recordingId = uploadRecording(User::factory()->create())->json('data.id');

    $this->actingAs(User::factory()->create())
        ->getJson(route('recordings.show', $recordingId))
        ->assertForbidden();
});

it('saves the raw transcript and says so when Claude fails', function () {
    $user = User::factory()->create();
    hearRecordingAs('This is important. Send the offer to Ms Schneider.');
    interpretRecordingAs(NoteInterpretationFailedException::becauseClaudeStopped('refusal'));

    uploadRecording($user)
        ->assertJsonPath('data.status', 'completed')
        ->assertJsonPath('data.needs_attention', true);

    expect($user->notes()->sole())
        ->content->toBe('This is important. Send the offer to Ms Schneider.')
        ->is_important->toBeTrue();
});

it('saves nothing and explains when nothing was heard', function () {
    $user = User::factory()->create();
    hearRecordingAs(new NothingHeardException);

    uploadRecording($user)
        ->assertJsonPath('data.status', 'failed')
        ->assertJsonPath('data.message', 'I could not hear anything. Please try again, a little closer to the microphone.');

    expect(Note::query()->count() + Task::query()->count())->toBe(0);
});

it('saves nothing and explains when the transcription fails', function () {
    $user = User::factory()->create();
    hearRecordingAs(TranscriptionFailedException::becauseSpeechModelFailed('failed to load model'));

    try {
        uploadRecording($user);
    } catch (TranscriptionFailedException) {
        // The test queue runs the job inside the request, so its failure surfaces here.
    }

    $this->getJson(route('recordings.show', $user->recordings()->sole()))
        ->assertJsonPath('data.status', 'failed')
        ->assertJsonPath('data.expected_kind', null)
        ->assertJsonPath('data.message', 'The recording could not be transcribed. Please try again.');

    expect(Note::query()->count() + Task::query()->count())->toBe(0);
});

it('rejects invalid uploads', function (array $overrides, string $field) {
    hearRecordingAs('Buy milk.');

    uploadRecording(User::factory()->create(), $overrides)->assertJsonValidationErrors($field);

    expect(Note::query()->count() + Task::query()->count())->toBe(0);
})->with([
    'no file' => [['audio' => null], 'audio'],
    'not a file' => [['audio' => 'hello'], 'audio'],
    'not audio' => [['audio' => UploadedFile::fake()->create('note.pdf', 24, 'application/pdf')], 'audio'],
    'too large' => [['audio' => UploadedFile::fake()->create('note.webm', 5000, 'video/webm')], 'audio'],
    'missing day' => [['recorded_on' => null], 'recorded_on'],
    'day in the wrong format' => [['recorded_on' => '15.12.2026'], 'recorded_on'],
    'day too far away' => [['recorded_on' => '2020-01-01'], 'recorded_on'],
]);

it('accepts what browsers record', function (string $name, string $mimeType) {
    $user = User::factory()->create();
    hearRecordingAs('Buy milk.');

    uploadRecording($user, ['audio' => UploadedFile::fake()->create($name, 24, $mimeType)])
        ->assertAccepted();

    expect($user->notes()->count())->toBe(1);
})->with([
    'chrome and firefox' => ['note.webm', 'video/webm'],
    'safari' => ['note.mp4', 'audio/mp4'],
    'ogg' => ['note.ogg', 'audio/ogg'],
]);

it('limits how many recordings a user may send per minute', function () {
    $user = User::factory()->create();
    hearRecordingAs('Buy milk.');

    foreach (range(1, 6) as $attempt) {
        uploadRecording($user)->assertAccepted();
    }

    uploadRecording($user)->assertTooManyRequests();

    expect($user->notes()->count())->toBe(6);
});

it('prunes recordings that are older than a day, with their audio', function () {
    Queue::fake();
    $user = User::factory()->create();
    uploadRecording($user);
    uploadRecording($user);
    $old = $user->recordings()->oldest('id')->first();
    $old->forceFill(['created_at' => now()->subDays(2)])->save();

    $this->artisan('model:prune', ['--model' => [Recording::class]])->assertSuccessful();

    expect($user->recordings()->count())->toBe(1);
    Storage::disk('local')->assertMissing($old->path);
});
