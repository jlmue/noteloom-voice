<?php

namespace App\Http\Controllers\Calendar;

use App\Actions\Calendar\TestCalendarConnectionAction;
use App\Enums\CalendarProviderEnum;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * "Test and connect" for Synology Calendar, which has no consent page.
 */
class CalendarConnectionTestController extends Controller
{
    public function store(Request $request, CalendarProviderEnum $provider, TestCalendarConnectionAction $testConnection): RedirectResponse
    {
        $connection = $request->user()->findCalendarConnection($provider);
        Gate::authorize('update', $connection);

        $isConnected = $testConnection->testConnection($connection);

        Inertia::flash('toast', $isConnected
            ? ['type' => 'success', 'message' => __('Calendar connected. Your tasks with a due date are on their way.')]
            : ['type' => 'error', 'message' => __('The calendar could not be reached with these credentials.')]);

        return back();
    }
}
