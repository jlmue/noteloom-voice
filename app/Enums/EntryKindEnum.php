<?php

namespace App\Enums;

/**
 * The two kinds of entries. The values are also the names of the morph map,
 * so they are what the database stores where a row points at a note or a task.
 */
enum EntryKindEnum: string
{
    case Note = 'note';
    case Task = 'task';
}
