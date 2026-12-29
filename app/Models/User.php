<?php

namespace App\Models;

use App\Enums\CalendarProviderEnum;
use App\Enums\RoleEnum;
use App\Observers\UserObserver;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $avatar_path
 * @property string|null $claude_api_key
 * @property int $daily_solution_limit
 * @property-read bool $has_claude_api_key
 * @property-read string|null $avatar
 * @property-read RoleEnum|null $assigned_role
 * @property-read bool $is_superadmin
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'avatar_path', 'claude_api_key', 'daily_solution_limit'])]
#[Appends(['avatar', 'has_claude_api_key'])]
#[ObservedBy(UserObserver::class)]
#[Hidden(['password', 'avatar_path', 'claude_api_key', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @return HasMany<Note, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return HasMany<CalendarConnection, $this>
     */
    public function calendarConnections(): HasMany
    {
        return $this->hasMany(CalendarConnection::class);
    }

    /**
     * The user's connection to one calendar service, a 404 without one.
     */
    public function findCalendarConnection(CalendarProviderEnum $provider): CalendarConnection
    {
        return $this->calendarConnections()->where('provider', $provider)->firstOrFail();
    }

    /**
     * The GitLab project the user's tasks are synced into, if they set one up.
     *
     * @return HasOne<GitlabConnection, $this>
     */
    public function gitlabConnection(): HasOne
    {
        return $this->hasOne(GitlabConnection::class);
    }

    /**
     * The URL of the profile picture, null without one.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar_path === null
            ? null
            : Storage::disk('public')->url($this->avatar_path));
    }

    /**
     * @return HasMany<Recording, $this>
     */
    public function recordings(): HasMany
    {
        return $this->hasMany(Recording::class);
    }

    /**
     * Whether Claude writes this user's notes, which takes their own API key.
     */
    public function canUseClaude(): bool
    {
        return filled($this->claude_api_key);
    }

    /**
     * The browser learns only whether a key is saved, never the key itself.
     *
     * @return Attribute<bool, never>
     */
    protected function hasClaudeApiKey(): Attribute
    {
        return Attribute::get(fn (): bool => $this->canUseClaude());
    }

    /**
     * The one role the user holds, null for an account that has none yet. Not named "role": spatie's User::role() scope needs that name.
     *
     * @return Attribute<RoleEnum|null, never>
     */
    protected function assignedRole(): Attribute
    {
        return Attribute::get(fn (): ?RoleEnum => RoleEnum::tryFrom((string) $this->getRoleNames()->first()));
    }

    /**
     * A superadmin passes every authorization check, see AppServiceProvider.
     *
     * @return Attribute<bool, never>
     */
    protected function isSuperadmin(): Attribute
    {
        return Attribute::get(fn (): bool => $this->assigned_role === RoleEnum::Superadmin);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'claude_api_key' => 'encrypted',
            'daily_solution_limit' => 'integer',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
