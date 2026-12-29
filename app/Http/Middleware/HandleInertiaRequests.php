<?php

namespace App\Http\Middleware;

use App\Actions\Tasks\ListOpenDueDatesAction;
use App\Enums\PermissionEnum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
                // What the navigation offers; the routes check the same permissions again.
                'can' => [
                    'viewTaskTimeline' => $request->user()?->can(PermissionEnum::ViewTaskTimeline->value) ?? false,
                    'manageUsers' => $request->user()?->can(PermissionEnum::ManageUsers->value) ?? false,
                    'viewRoles' => $request->user()?->can(PermissionEnum::ViewRoles->value) ?? false,
                ],
            ],
            'locale' => app()->getLocale(),
            'locales' => config()->array('translation.supported_locales'),
            'translations' => fn (): array => $this->translations(app()->getLocale()),
            'openDueDates' => fn (): array => $request->user() === null
                ? []
                : app(ListOpenDueDatesAction::class)->listOpenDueDatesAroundToday($request->user()),
            'voice' => [
                'maxRecordingSeconds' => config()->integer('voice.recording.max_seconds'),
                'maxUploadKilobytes' => config()->integer('voice.recording.max_upload_kilobytes'),
            ],
        ];
    }

    /**
     * The texts of lang/{locale}.json for the frontend, keyed by their English wording.
     *
     * @return array<string, string>
     */
    private function translations(string $locale): array
    {
        $path = lang_path("{$locale}.json");

        return File::exists($path) ? File::json($path) : [];
    }
}
