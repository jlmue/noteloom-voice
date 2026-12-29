<?php

namespace App\Enums;

/**
 * Why a calendar connection stopped working. The profile page explains each case.
 */
enum CalendarErrorEnum: string
{
    /** The user withdrew the consent, or the refresh token expired. */
    case AccessRevoked = 'access_revoked';

    /** The provider no longer accepts the client secret or the password. */
    case CredentialsRejected = 'credentials_rejected';

    /** The calendar server did not answer the connection test as a calendar would. */
    case Unreachable = 'unreachable';

    /** A task could not be synced, even after several attempts. */
    case SyncFailed = 'sync_failed';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * What the profile page tells the user, in the active locale.
     */
    public function label(): string
    {
        return match ($this) {
            self::AccessRevoked => __('The calendar no longer grants access. Please connect it again.'),
            self::CredentialsRejected => __('The calendar rejected the saved credentials. Check them and connect again.'),
            self::Unreachable => __('The calendar did not answer at this address. Check the address and try again.'),
            self::SyncFailed => __('A task could not be synced. The next change to it is tried again.'),
        };
    }

    /**
     * Whether the user has to connect again before anything can be synced.
     */
    public function endsConnection(): bool
    {
        return $this === self::AccessRevoked || $this === self::CredentialsRejected;
    }
}
