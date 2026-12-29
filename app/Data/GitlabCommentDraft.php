<?php

namespace App\Data;

use App\Models\Solution;
use App\Models\SolutionMessage;

/**
 * A solution or a chat message as the GitLab comment it becomes. The marker
 * is a hidden HTML comment inside the body by which the sync finds it again.
 */
final readonly class GitlabCommentDraft
{
    public function __construct(
        public Solution|SolutionMessage $source,
        public string $marker,
        public string $body,
    ) {}
}
