<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Recording Limits
    |--------------------------------------------------------------------------
    |
    | The browser stops a recording after "max_seconds" and the upload is
    | rejected above "max_upload_kilobytes". Keep that below PHP's
    | upload_max_filesize and post_max_size, which default to 2 MB; two
    | minutes of speech are about 500 KB. A recording whose loudest moment
    | stays below "silence_threshold_db" counts as silence and is not sent to
    | the speech model, which would otherwise invent words for it.
    |
    */

    'recording' => [
        'max_seconds' => (int) env('VOICE_MAX_RECORDING_SECONDS', 120),
        'max_upload_kilobytes' => (int) env('VOICE_MAX_UPLOAD_KILOBYTES', 1900),
        'silence_threshold_db' => (float) env('VOICE_SILENCE_THRESHOLD_DB', -50),
    ],

    /*
    |--------------------------------------------------------------------------
    | Speech To Text
    |--------------------------------------------------------------------------
    |
    | Speech is transcribed on this machine: ffmpeg converts the recording to
    | 16 kHz mono WAV and whisper.cpp turns it into text. PHP-FPM does not
    | know your shell's PATH, so set absolute paths to both binaries.
    |
    */

    'ffmpeg' => [
        'binary' => env('FFMPEG_BINARY', 'ffmpeg'),
    ],

    'whisper' => [
        'binary' => env('WHISPER_BINARY', 'whisper-cli'),
        'model' => env('WHISPER_MODEL', storage_path('app/whisper/ggml-large-v3-turbo-q5_0.bin')),
        'language' => env('WHISPER_LANGUAGE', 'auto'),
        'timeout_seconds' => (int) env('WHISPER_TIMEOUT_SECONDS', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Spoken Commands
    |--------------------------------------------------------------------------
    |
    | Saying one of the "important" phrases marks the note as important.
    | Saying one of the "task" phrases turns the note into a task, so "add
    | this as a task" works as well as the word alone. Phrases match whole
    | words, whatever the case or punctuation, so "unimportant", "unwichtig",
    | "tasks", "Aufgaben" and "задачи" do not count. Russian
    | changes a word by its role, so both "задача" and "задачу" ("as a task") are listed.
    |
    */

    'keywords' => [
        'important' => ['important', 'wichtig', 'high priority', 'важно', 'высокий приоритет'],
        'task' => ['task', 'aufgabe', 'задача', 'задачу'],
    ],

];
