<?php

namespace App\Models;

use App\Enums\CalendarErrorEnum;
use App\Enums\CalendarProviderEnum;
use Carbon\CarbonImmutable;
use Database\Factories\CalendarConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One calendar a user syncs their tasks into, with the credentials it takes.
 * Secrets are encrypted in the database and never leave the server.
 *
 * @property int $id
 * @property int $user_id
 * @property CalendarProviderEnum $provider
 * @property string|null $client_id
 * @property string|null $client_secret
 * @property string|null $tenant
 * @property string|null $server_url
 * @property string|null $username
 * @property string|null $password
 * @property string|null $refresh_token
 * @property CarbonImmutable|null $connected_at
 * @property CalendarErrorEnum|null $last_error
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
#[Fillable(['provider', 'client_id', 'client_secret', 'tenant', 'server_url', 'username', 'password', 'refresh_token', 'connected_at', 'last_error'])]
#[Hidden(['client_id', 'client_secret', 'tenant', 'server_url', 'username', 'password', 'refresh_token'])]
class CalendarConnection extends Model
{
    /** @use HasFactory<CalendarConnectionFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<CalendarEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(CalendarEvent::class);
    }

    public function isConnected(): bool
    {
        return $this->connected_at !== null;
    }

    /**
     * @param  Builder<CalendarConnection>  $query
     */
    #[Scope]
    protected function connected(Builder $query): void
    {
        $query->whereNotNull('connected_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'provider' => CalendarProviderEnum::class,
            'client_secret' => 'encrypted',
            'password' => 'encrypted',
            'refresh_token' => 'encrypted',
            'connected_at' => 'datetime',
            'last_error' => CalendarErrorEnum::class,
        ];
    }
}
