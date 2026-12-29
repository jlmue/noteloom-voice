<?php

namespace App\Actions\Recordings;

use App\Actions\Notes\CreateNoteAction;
use App\Actions\Tasks\CreateTaskAction;
use App\Contracts\EntryInterface;
use App\Contracts\NoteInterpreterFactoryInterface;
use App\Contracts\SpeechTranscriberInterface;
use App\Data\NoteData;
use App\Data\NoteDraft;
use App\Data\RecordedEntry;
use App\Data\TaskData;
use App\Data\VoiceCommands;
use App\Enums\EntryKindEnum;
use App\Exceptions\NoteInterpretationFailedException;
use App\Models\Recording;
use App\Models\User;
use App\Services\Voice\PlainNoteInterpreter;
use App\Services\Voice\VoiceCommandDetector;
use Illuminate\Database\Eloquent\Model;

/**
 * The voice flow in one place: recording → transcript → draft → saved note or task.
 * It runs on the queue, see ProcessRecordingJob.
 */
final readonly class CreateEntryFromRecordingAction
{
    public function __construct(
        private SpeechTranscriberInterface $transcriber,
        private NoteInterpreterFactoryInterface $interpreterFactory,
        private PlainNoteInterpreter $plainInterpreter,
        private VoiceCommandDetector $commandDetector,
        private CreateNoteAction $createNote,
        private CreateTaskAction $createTask,
    ) {}

    public function createEntryFromRecording(Recording $recording, string $audioPath): RecordedEntry
    {
        $transcript = $this->transcriber->transcribeAudio($audioPath);
        $commands = $this->commandDetector->detectCommands($transcript);
        $this->announceExpectedKind($recording, $commands);
        $draft = $this->writeDraft($recording, $transcript);

        return new RecordedEntry($this->saveDraft($recording->user, $draft, $commands), $draft->isAiWritten);
    }

    /**
     * The browser asks how far the recording is while Claude writes, so it can
     * already say whether a note or a task is coming. A spoken due date can
     * still turn a note into a task once the draft is written.
     */
    private function announceExpectedKind(Recording $recording, VoiceCommands $commands): void
    {
        $recording->update(['expected_kind' => $commands->isTask ? EntryKindEnum::Task : EntryKindEnum::Note]);
    }

    /**
     * The word "task" or a spoken due date makes it a task; anything else is a note.
     */
    private function saveDraft(User $user, NoteDraft $draft, VoiceCommands $commands): EntryInterface&Model
    {
        if ($commands->isTask || $draft->hasDueDate()) {
            return $this->createTask->createTask($user, new TaskData($draft->texts, $commands->isImportant, $draft->dueDate));
        }

        return $this->createNote->createNote($user, new NoteData($draft->texts, $commands->isImportant));
    }

    /**
     * Claude writes the entry in every language at once, so switching the
     * language later costs nothing. A recording is never lost: when Claude
     * fails, the raw transcript becomes the entry in the language picked while recording.
     */
    private function writeDraft(Recording $recording, string $transcript): NoteDraft
    {
        try {
            return $this->interpreterFactory->makeInterpreterFor($recording->user)
                ->interpretTranscript($transcript, $recording->recorded_on, $recording->locale);
        } catch (NoteInterpretationFailedException $exception) {
            report($exception);

            return $this->plainInterpreter->interpretTranscript($transcript, $recording->recorded_on, $recording->locale);
        }
    }
}
