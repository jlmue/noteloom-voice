<?php

namespace App\Enums;

enum SolutionStatusEnum: string
{
    case Searching = 'searching';
    case Found = 'found';
    case Failed = 'failed';
}
