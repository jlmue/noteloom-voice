<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Profile\SetDailySolutionLimitAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\DailySolutionLimitUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class DailySolutionLimitController extends Controller
{
    public function update(DailySolutionLimitUpdateRequest $request, SetDailySolutionLimitAction $setDailySolutionLimit): RedirectResponse
    {
        $setDailySolutionLimit->setDailySolutionLimit($request->user(), $request->limit());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Daily limit saved.')]);

        return back();
    }
}
