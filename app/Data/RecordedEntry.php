<?php

namespace App\Data;

use App\Contracts\EntryInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * The note or task saved from a recording, and whether Claude wrote its text.
 */
final readonly class RecordedEntry
{
    public function __construct(
        public EntryInterface&Model $entry,
        public bool $wasWrittenByAi,
    ) {}
}
