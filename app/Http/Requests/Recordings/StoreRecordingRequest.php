<?php

namespace App\Http\Requests\Recordings;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class StoreRecordingRequest extends FormRequest
{
    /**
     * What browsers record: WebM (Chrome, Firefox, Edge), MP4 (Safari), Ogg and WAV.
     * An audio-only WebM or MP4 file is detected as "video/…", so both are listed.
     */
    private const array RECORDING_MIME_TYPES = [
        'audio/webm', 'video/webm',
        'audio/mp4', 'video/mp4', 'audio/x-m4a',
        'audio/ogg',
        'audio/wav', 'audio/x-wav',
    ];

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'audio' => [
                'required',
                'file',
                'mimetypes:'.implode(',', self::RECORDING_MIME_TYPES),
                'min:1',
                'max:'.config()->integer('voice.recording.max_upload_kilobytes'),
            ],
            // The day on the user's device, so "tomorrow" means their tomorrow.
            'recorded_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:yesterday', 'before_or_equal:tomorrow'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'audio.mimetypes' => __('This recording format is not supported.'),
            'audio.max' => __('The recording is too long. Please keep it shorter.'),
            'audio.uploaded' => __('The recording is too long. Please keep it shorter.'),
        ];
    }

    public function recording(): UploadedFile
    {
        return $this->file('audio');
    }

    public function recordedOn(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $this->validated('recorded_on'));
    }
}
