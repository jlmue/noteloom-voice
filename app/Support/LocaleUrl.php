<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Knows the locales of the application and how they appear in an address.
 *
 * Every page carries its locale in the first path segment, the default locale
 * included: /en/notes as much as /de/notes.
 */
class LocaleUrl
{
    /**
     * @return list<string>
     */
    public static function supportedLocales(): array
    {
        return array_keys(config()->array('translation.supported_locales'));
    }

    public static function isSupported(string $locale): bool
    {
        return in_array($locale, self::supportedLocales(), true);
    }

    public static function defaultLocale(): string
    {
        return config()->string('app.fallback_locale');
    }

    /**
     * Whether the request matched one of the pages under the locale prefix.
     */
    public static function isLocalizedRequest(Request $request): bool
    {
        return str_starts_with((string) $request->route()?->uri(), '{locale}');
    }

    /**
     * The path a locale-free path has in one locale: "notes" becomes "/de/notes".
     */
    public static function localizedPath(string $path, string $locale): string
    {
        return rtrim("/{$locale}/".trim($path, '/'), '/');
    }

    /**
     * The locale a path of this application starts with, if it names one.
     */
    public static function localeOfPath(string $path): ?string
    {
        $firstSegment = explode('/', trim($path, '/'))[0];

        return self::isSupported($firstSegment) ? $firstSegment : null;
    }
}
