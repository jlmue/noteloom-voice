<?php

namespace App\Data;

/**
 * A comment on an issue as GitLab lists it. GitLab calls a comment a note.
 */
final readonly class GitlabNoteData
{
    public function __construct(
        public int $id,
        public string $body,
    ) {}
}
