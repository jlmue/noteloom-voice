<?php

namespace App\Exceptions;

use App\Enums\GitlabErrorEnum;

/**
 * A request to GitLab failed. The error is what the profile page shows.
 */
class GitlabRequestFailedException extends GitlabException
{
    private function __construct(public readonly GitlabErrorEnum $error)
    {
        parent::__construct($error->description());
    }

    public static function becauseServerDidNotAnswer(): self
    {
        return new self(GitlabErrorEnum::Unreachable);
    }

    public static function becauseOfStatus(int $status): self
    {
        return new self(GitlabErrorEnum::fromStatus($status));
    }

    public static function becauseAnswerWasIncomplete(): self
    {
        return new self(GitlabErrorEnum::Failed);
    }
}
