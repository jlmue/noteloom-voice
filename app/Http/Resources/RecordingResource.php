<?php

namespace App\Http\Resources;

use App\Contracts\EntryInterface;
use App\Enums\EntryKindEnum;
use App\Enums\RecordingStatusEnum;
use App\Models\Recording;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * How far a recording is, for the browser that waits for its note or task.
 *
 * @mixin Recording
 */
class RecordingResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            // What the spoken command makes it, known once transcribed: shown while Claude writes.
            'expected_kind' => $this->expected_kind?->value,
            // What the recording became: the kind tells the browser which list to open.
            'kind' => $this->entry?->kind()->value,
            'entry' => $this->entry === null ? null : $this->entryResource($this->entry),
            'message' => $this->message(),
            'needs_attention' => $this->status === RecordingStatusEnum::Completed && ! $this->was_written_by_ai,
        ];
    }

    private function entryResource(EntryInterface $entry): JsonResource
    {
        return match ($entry->kind()) {
            EntryKindEnum::Note => NoteResource::make($entry),
            EntryKindEnum::Task => TaskResource::make($entry),
        };
    }

    /**
     * What the user is told once the recording is done or has failed.
     */
    private function message(): ?string
    {
        if ($this->status === RecordingStatusEnum::Failed) {
            return $this->failure?->message();
        }

        if ($this->entry === null) {
            return null;
        }

        $saved = match ($this->entry->kind()) {
            EntryKindEnum::Note => __('Note saved.'),
            EntryKindEnum::Task => __('Task added.'),
        };

        return $this->was_written_by_ai ? $saved : $saved.' '.$this->rawTranscriptHint();
    }

    private function rawTranscriptHint(): string
    {
        return $this->user->canUseClaude()
            ? __('Claude was not available, so this is the raw transcript.')
            : __('Add your Claude API key in the settings for tidy notes and due dates.');
    }
}
