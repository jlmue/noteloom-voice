<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Gitlab\RemoveGitlabConnectionAction;
use App\Actions\Gitlab\SaveGitlabConnectionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\GitlabConnectionUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class GitlabConnectionController extends Controller
{
    public function update(GitlabConnectionUpdateRequest $request, SaveGitlabConnectionAction $saveGitlabConnection): RedirectResponse
    {
        $saveGitlabConnection->saveConnection($request->user(), $request->toConnectionData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('GitLab connection saved.')]);

        return back();
    }

    public function destroy(Request $request, RemoveGitlabConnectionAction $removeGitlabConnection): RedirectResponse
    {
        $removeGitlabConnection->removeConnection($request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('GitLab connection removed.')]);

        return back();
    }
}
