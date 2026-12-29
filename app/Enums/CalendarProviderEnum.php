<?php

namespace App\Enums;

enum CalendarProviderEnum: string
{
    case Google = 'google';
    case Outlook = 'outlook';
    case Synology = 'synology';

    /**
     * Google and Microsoft only let an app write to a calendar after the user
     * has agreed on their consent page. Synology Calendar takes a username and
     * a password (CalDAV).
     */
    public function usesOAuth(): bool
    {
        return $this !== self::Synology;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * @return list<string>
     */
    public static function oauthValues(): array
    {
        return [self::Google->value, self::Outlook->value];
    }
}
