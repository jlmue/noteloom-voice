<?php

namespace App\Http\Controllers\Calendar;

use App\Actions\Calendar\CompleteCalendarAuthorizationAction;
use App\Actions\Calendar\DisconnectCalendarAction;
use App\Enums\CalendarErrorEnum;
use App\Enums\CalendarProviderEnum;
use App\Exceptions\CalendarAccessLostException;
use App\Exceptions\CalendarException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Calendar\CalendarAuthorizationCallbackRequest;
use App\Services\Calendar\CalendarOAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;

/**
 * The consent of Google and Microsoft: out to their page, back with a code.
 */
class CalendarAuthorizationController extends Controller
{
    /**
     * Send the user to the provider's consent page. The random state stays in
     * the session and must come back unchanged.
     */
    public function redirect(Request $request, CalendarProviderEnum $provider, CalendarOAuthService $oauth): RedirectResponse
    {
        $connection = $request->user()->findCalendarConnection($provider);
        Gate::authorize('update', $connection);

        $state = Str::random(CalendarAuthorizationCallbackRequest::STATE_LENGTH);
        $request->session()->put(CalendarAuthorizationCallbackRequest::STATE_SESSION_KEY.'.'.$provider->value, $state);

        return redirect()->away($oauth->authorizationUrl($connection, $state));
    }

    public function callback(CalendarAuthorizationCallbackRequest $request, CalendarProviderEnum $provider, CompleteCalendarAuthorizationAction $completeAuthorization): RedirectResponse
    {
        $connection = $request->user()->findCalendarConnection($provider);
        Gate::authorize('update', $connection);

        $code = $request->code();

        if (! $request->hasValidState($provider->value) || $code === null) {
            return $this->backToProfile('error', __('The calendar was not connected. Please try again.'));
        }

        try {
            $completeAuthorization->completeAuthorization($connection, $code);
        } catch (CalendarException $exception) {
            report($exception);

            return $this->backToProfile('error', $this->describeFailure($exception));
        }

        return $this->backToProfile('success', __('Calendar connected. Your tasks with a due date are on their way.'));
    }

    public function destroy(Request $request, CalendarProviderEnum $provider, DisconnectCalendarAction $disconnectCalendar): RedirectResponse
    {
        $connection = $request->user()->findCalendarConnection($provider);
        Gate::authorize('update', $connection);

        $disconnectCalendar->disconnectCalendar($connection);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Calendar disconnected.')]);

        return back();
    }

    private function describeFailure(CalendarException $exception): string
    {
        $isRejected = $exception instanceof CalendarAccessLostException
            && $exception->reason === CalendarErrorEnum::CredentialsRejected;

        return $isRejected
            ? __('The provider rejected the client ID or the client secret.')
            : __('The calendar was not connected. Please try again.');
    }

    private function backToProfile(string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return to_route('profile.edit');
    }
}
