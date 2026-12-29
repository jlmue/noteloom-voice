<?php

namespace App\Enums;

enum RecordingStatusEnum: string
{
    case Processing = 'processing';
    case Completed = 'completed';
    case Failed = 'failed';
}
