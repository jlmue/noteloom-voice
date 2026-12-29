<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Profile\RemoveClaudeApiKeyAction;
use App\Actions\Profile\SaveClaudeApiKeyAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ClaudeApiKeyUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ClaudeApiKeyController extends Controller
{
    public function update(ClaudeApiKeyUpdateRequest $request, SaveClaudeApiKeyAction $saveClaudeApiKey): RedirectResponse
    {
        $saveClaudeApiKey->saveClaudeApiKey($request->user(), $request->apiKey());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Claude API key saved.')]);

        return back();
    }

    public function destroy(Request $request, RemoveClaudeApiKeyAction $removeClaudeApiKey): RedirectResponse
    {
        $removeClaudeApiKey->removeClaudeApiKey($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Claude API key removed.')]);

        return back();
    }
}
