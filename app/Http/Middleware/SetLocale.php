<?php

namespace App\Http\Middleware;

use App\Support\LocaleUrl;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Picks the language from the address, then the page the request came from, the cookie, and English last.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $urlLocale = $this->localeFromUrl($request);
        $locale = $urlLocale ?? $this->localeFromVisitor($request);

        App::setLocale($locale);

        // Every route() call in this request now links onward in this language.
        URL::defaults(['locale' => $locale]);

        // Read, so it leaves the route instead of reaching controllers as their first argument.
        if ($urlLocale !== null) {
            $request->route()?->forgetParameter('locale');
        }

        return $next($request);
    }

    private function localeFromUrl(Request $request): ?string
    {
        if (! LocaleUrl::isLocalizedRequest($request)) {
            return null;
        }

        $locale = $request->route()?->parameter('locale');

        return is_string($locale) && LocaleUrl::isSupported($locale) ? $locale : null;
    }

    private function localeFromVisitor(Request $request): string
    {
        return $this->localeFromReferer($request)
            ?? $this->localeFromCookie($request)
            ?? LocaleUrl::defaultLocale();
    }

    /**
     * The language of the page this request was sent from, if it is one of ours.
     */
    private function localeFromReferer(Request $request): ?string
    {
        $referer = (string) $request->headers->get('referer');

        if (! str_starts_with($referer, $request->getSchemeAndHttpHost().'/')) {
            return null;
        }

        return LocaleUrl::localeOfPath((string) parse_url($referer, PHP_URL_PATH));
    }

    private function localeFromCookie(Request $request): ?string
    {
        $locale = $request->cookie(config()->string('translation.cookie_name'));

        return is_string($locale) && LocaleUrl::isSupported($locale) ? $locale : null;
    }
}
