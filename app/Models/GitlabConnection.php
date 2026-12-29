<?php

namespace App\Models;

use App\Enums\GitlabErrorEnum;
use Carbon\CarbonImmutable;
use Database\Factories\GitlabConnectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The GitLab project a user syncs their tasks into, with the access token it
 * takes. The token is encrypted in the database and never leaves the server.
 *
 * @property int $id
 * @property int $user_id
 * @property string $base_url
 * @property string $project
 * @property string $token
 * @property bool $is_enabled
 * @property CarbonImmutable|null $last_synced_at
 * @property GitlabErrorEnum|null $last_error
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
#[Fillable(['base_url', 'project', 'token', 'is_enabled', 'last_synced_at', 'last_error'])]
#[Hidden(['token'])]
class GitlabConnection extends Model
{
    /** @use HasFactory<GitlabConnectionFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Whether the connection points at the given project of the given GitLab.
     * The IDs stored with tasks and solutions are only valid there.
     */
    public function pointsAt(string $baseUrl, string $project): bool
    {
        return $this->base_url === $baseUrl && $this->project === $project;
    }

    /**
     * Connections whose owner switched the sync on.
     *
     * @param  Builder<GitlabConnection>  $query
     */
    #[Scope]
    protected function enabled(Builder $query): void
    {
        $query->where('is_enabled', true);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'token' => 'encrypted',
            'is_enabled' => 'boolean',
            'last_synced_at' => 'datetime',
            'last_error' => GitlabErrorEnum::class,
        ];
    }
}
