<?php

namespace App\Data;

/**
 * An issue as GitLab lists it: its number in the project and its text.
 */
final readonly class GitlabIssueData
{
    public function __construct(
        public int $iid,
        public string $description,
    ) {}
}
