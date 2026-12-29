<?php

namespace App\Data;

/**
 * The commands a user gave by voice while recording a note.
 */
final readonly class VoiceCommands
{
    public function __construct(
        public bool $isImportant,
        public bool $isTask,
    ) {}
}
