<?php

namespace App\Providers;

use App\Enums\EntryKindEnum;
use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureEntries();
        $this->configureRateLimiting();
        $this->configureAuthorization();
    }

    /**
     * A superadmin may do anything; every other check falls through to the policies and permissions.
     */
    protected function configureAuthorization(): void
    {
        Gate::before(fn (User $user): ?bool => $user->is_superadmin ? true : null);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        // The locale of page addresses outside a request; SetLocale replaces it inside one.
        URL::defaults(['locale' => config('app.fallback_locale')]);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Notes and tasks are two models. Solutions and recordings point at either.
     */
    protected function configureEntries(): void
    {
        // The database stores "note" and "task" where a row points at one, not class names.
        Relation::morphMap([
            EntryKindEnum::Note->value => Note::class,
            EntryKindEnum::Task->value => Task::class,
        ]);

        // Bound here, {note} and {task} resolve for the shared SolutionController without a typed parameter.
        Route::model('note', Note::class);
        Route::model('task', Task::class);
    }

    /**
     * Limit how often one user may call the app, and how often they may record.
     *
     * Recordings get a tight limit of their own: each one runs the speech
     * model on this machine and a paid request to Claude.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('notes', fn (Request $request): Limit => Limit::perMinute(120)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('recordings', fn (Request $request): Limit => Limit::perMinute(6)
            ->by($request->user()?->id ?: $request->ip()));
        // Saving credentials and connecting a calendar: rare, and each call reaches another server.
        RateLimiter::for('calendar-connections', fn (Request $request): Limit => Limit::perMinute(12)
            ->by($request->user()?->id ?: $request->ip()));
        // Searches and follow-up answers are paid and hold a worker for minutes, so a day has a cap too.
        RateLimiter::for('solutions', fn (Request $request): array => [
            Limit::perMinute(6)->by('minute|'.($request->user()?->id ?: $request->ip())),
            Limit::perDay(config()->integer('solutions.requests_per_day'))->by('day|'.($request->user()?->id ?: $request->ip())),
        ]);
    }
}
