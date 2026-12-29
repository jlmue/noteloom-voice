<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * A task as the GitLab issue it becomes.
 */
final readonly class GitlabIssueDraft
{
    public function __construct(
        public string $title,
        public string $description,
        public ?CarbonImmutable $dueDate,
    ) {}
}
