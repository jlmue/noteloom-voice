<?php

namespace App\Enums;

/**
 * The columns of the task board.
 */
enum TaskStageEnum: string
{
    case ToDo = 'todo';
    case InProgress = 'in_progress';
    case Done = 'done';
}
