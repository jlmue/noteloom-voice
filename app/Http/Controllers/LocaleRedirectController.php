<?php

namespace App\Http\Controllers;

use App\Support\LocaleUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Forwards an address without a locale to the same page in the user's language.
 *
 * Registered as the route fallback. /notes becomes /en/notes or /de/notes,
 * and the bare domain becomes /en or /de. Anything that is no page stays a 404.
 */
class LocaleRedirectController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $target = LocaleUrl::localizedPath($request->path(), App::getLocale());

        abort_unless($this->isLocalizedPage($target), 404);

        $query = $request->getQueryString();

        // Temporary, because the target depends on who is asking.
        return redirect($target.($query === null ? '' : '?'.$query));
    }

    /**
     * Guards against answering a typo with a redirect to a second 404.
     */
    private function isLocalizedPage(string $target): bool
    {
        try {
            return ! Route::getRoutes()->match(Request::create($target))->isFallback;
        } catch (HttpExceptionInterface) {
            return false;
        }
    }
}
