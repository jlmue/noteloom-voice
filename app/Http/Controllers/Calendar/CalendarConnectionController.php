<?php

namespace App\Http\Controllers\Calendar;

use App\Actions\Calendar\RemoveCalendarConnectionAction;
use App\Actions\Calendar\SaveCalendarConnectionAction;
use App\Enums\CalendarProviderEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Calendar\SaveCalendarConnectionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * The credentials of one calendar service in the profile.
 */
class CalendarConnectionController extends Controller
{
    public function update(SaveCalendarConnectionRequest $request, CalendarProviderEnum $provider, SaveCalendarConnectionAction $saveConnection): RedirectResponse
    {
        $saveConnection->saveConnection($request->user(), $provider, $request->toCredentials());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Calendar credentials saved.')]);

        return back();
    }

    public function destroy(Request $request, CalendarProviderEnum $provider, RemoveCalendarConnectionAction $removeConnection): RedirectResponse
    {
        $connection = $request->user()->findCalendarConnection($provider);
        Gate::authorize('delete', $connection);

        $removeConnection->removeConnection($connection);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Calendar credentials removed.')]);

        return back();
    }
}
