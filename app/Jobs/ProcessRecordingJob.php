<?php

namespace App\Jobs;

use App\Actions\Recordings\CreateEntryFromRecordingAction;
use App\Enums\RecordingFailureEnum;
use App\Enums\RecordingStatusEnum;
use App\Exceptions\NothingHeardException;
use App\Models\Recording;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Turns one recording into a note or a task: transcription, then the write-up by Claude.
 */
class ProcessRecordingJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 150;

    public function __construct(public Recording $recording) {}

    public function handle(CreateEntryFromRecordingAction $createEntryFromRecording): void
    {
        try {
            $recorded = $createEntryFromRecording->createEntryFromRecording(
                $this->recording,
                Storage::disk('local')->path($this->recording->path),
            );
        } catch (NothingHeardException) {
            $this->markAsFailed(RecordingFailureEnum::NothingHeard);

            return;
        }

        $this->recording->entry()->associate($recorded->entry);
        $this->recording->update([
            'status' => RecordingStatusEnum::Completed,
            'was_written_by_ai' => $recorded->wasWrittenByAi,
        ]);
        $this->deleteAudio();
    }

    /**
     * Anything else that goes wrong, a failed transcription included, ends here
     * after Laravel has logged it.
     */
    public function failed(?Throwable $exception): void
    {
        $this->markAsFailed(RecordingFailureEnum::TranscriptionFailed);
    }

    private function markAsFailed(RecordingFailureEnum $failure): void
    {
        $this->recording->update(['status' => RecordingStatusEnum::Failed, 'failure' => $failure]);
        $this->deleteAudio();
    }

    private function deleteAudio(): void
    {
        Storage::disk('local')->delete($this->recording->path);
    }
}
