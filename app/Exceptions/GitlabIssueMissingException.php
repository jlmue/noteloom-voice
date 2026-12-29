<?php

namespace App\Exceptions;

/**
 * The issue a task was synced to is no longer in the GitLab project.
 */
class GitlabIssueMissingException extends GitlabException
{
    public static function becauseGitlabDoesNotKnowIt(): self
    {
        return new self('GitLab no longer has the issue of this task.');
    }
}
