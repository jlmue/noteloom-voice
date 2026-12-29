<?php

namespace App\Actions\Recordings;

use App\Jobs\ProcessRecordingJob;
use App\Models\Recording;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;

final readonly class StoreRecordingAction
{
    private const string DIRECTORY = 'recordings';

    /**
     * Keep the audio and hand it to the queue. Transcribing and writing the
     * note take seconds, so the request does not wait for them.
     */
    public function storeRecording(User $user, UploadedFile $audio, CarbonImmutable $recordedOn): Recording
    {
        $recording = $user->recordings()->create([
            'path' => (string) $audio->store(self::DIRECTORY, 'local'),
            'recorded_on' => $recordedOn,
            'locale' => app()->getLocale(),
        ]);

        ProcessRecordingJob::dispatch($recording);

        return $recording;
    }
}
