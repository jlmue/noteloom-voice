<?php

namespace Tests\Fakes;

use App\Contracts\NoteInterpreterFactoryInterface;
use App\Contracts\NoteInterpreterInterface;
use App\Models\User;

/**
 * Hands every user the same interpreter, whatever their API key.
 */
final class FakeNoteInterpreterFactory implements NoteInterpreterFactoryInterface
{
    public function __construct(private readonly NoteInterpreterInterface $interpreter) {}

    public function makeInterpreterFor(User $user): NoteInterpreterInterface
    {
        return $this->interpreter;
    }
}
