<?php

namespace App\Services\Calendar;

/**
 * Refuses CalDAV addresses that are plainly not a calendar, against server-side request forgery.
 * Private networks stay allowed for a NAS and host names are not resolved: restrict outgoing traffic as well.
 */
final readonly class CalDavUrlGuard
{
    private const array BLOCKED_HOSTS = ['localhost', '0.0.0.0', '::', '::1'];

    public function isAllowed(string $url): bool
    {
        $parts = parse_url($url);

        if ($parts === false || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }

        $host = strtolower(trim($parts['host'] ?? '', '[]'));

        return $host !== '' && ! $this->isLocalHost($host);
    }

    private function isLocalHost(string $host): bool
    {
        return in_array($host, self::BLOCKED_HOSTS, true)
            || str_ends_with($host, '.localhost')
            || str_starts_with($host, '127.')
            || str_starts_with($host, '169.254.')
            || str_starts_with($host, 'fe80:');
    }
}
