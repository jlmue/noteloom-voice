<?php

namespace App\Enums;

/**
 * Why the last GitLab sync run of a user failed. The profile page explains each case.
 */
enum GitlabErrorEnum: string
{
    /** GitLab did not accept the access token (401). */
    case Unauthorized = 'unauthorized';

    /** The token is valid but may not write issues in the project (403). */
    case Forbidden = 'forbidden';

    /** GitLab knows no such project, or the token cannot see it (404). */
    case NotFound = 'not_found';

    /** GitLab asked to send fewer requests (429). */
    case RateLimited = 'rate_limited';

    /** GitLab answered with a server error (5xx). */
    case ServerError = 'server_error';

    /** No answer: wrong address, no network or a timeout. */
    case Unreachable = 'unreachable';

    /** Any other answer the sync cannot work with. */
    case Failed = 'failed';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromStatus(int $status): self
    {
        return match (true) {
            $status === 401 => self::Unauthorized,
            $status === 403 => self::Forbidden,
            $status === 404 => self::NotFound,
            $status === 429 => self::RateLimited,
            $status >= 500 => self::ServerError,
            default => self::Failed,
        };
    }

    /**
     * What the profile page tells the user, in the active locale.
     */
    public function label(): string
    {
        return match ($this) {
            self::Unauthorized => __('GitLab did not accept the access token. Check it or save a new one.'),
            self::Forbidden => __('The access token may not create issues in this project. It needs the scope “api” and at least the Reporter role.'),
            self::NotFound => __('GitLab did not find the project. Check the address and the project.'),
            self::RateLimited => __('GitLab asked to send fewer requests. The next run tries again.'),
            self::ServerError => __('GitLab answered with a server error. The next run tries again.'),
            self::Unreachable => __('GitLab did not answer at this address. Check the address; the next run tries again.'),
            self::Failed => __('GitLab gave an answer the sync cannot work with. The next run tries again.'),
        };
    }

    /**
     * One plain sentence for the console and the log. It never contains the
     * token or anything GitLab answered.
     */
    public function description(): string
    {
        return match ($this) {
            self::Unauthorized => 'GitLab did not accept the access token.',
            self::Forbidden => 'The access token may not write issues in the project.',
            self::NotFound => 'GitLab did not find the project.',
            self::RateLimited => 'GitLab asked to send fewer requests.',
            self::ServerError => 'GitLab answered with a server error.',
            self::Unreachable => 'GitLab did not answer.',
            self::Failed => 'GitLab gave an answer the sync cannot work with.',
        };
    }
}
