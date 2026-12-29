<?php

namespace App\Services\Calendar;

use App\Enums\CalendarProviderEnum;
use App\Exceptions\CalendarAccessLostException;
use App\Exceptions\CalendarSyncFailedException;
use App\Models\CalendarConnection;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * The OAuth 2 authorization-code flow of Google and Microsoft, run with the
 * OAuth app each user registered themselves (client ID and secret in the profile).
 */
final readonly class CalendarOAuthService
{
    /** An access token is dropped this long before it expires, so none dies mid-request. */
    private const int EXPIRY_MARGIN_SECONDS = 60;

    /**
     * The address the provider sends the user back to. It carries no locale,
     * because it must match the one registered in the OAuth app to the letter.
     */
    public function redirectUri(CalendarProviderEnum $provider): string
    {
        return route('calendar-connections.callback', ['provider' => $provider->value]);
    }

    public function authorizationUrl(CalendarConnection $connection, string $state): string
    {
        $query = http_build_query([
            'client_id' => $connection->client_id,
            'redirect_uri' => $this->redirectUri($connection->provider),
            'response_type' => 'code',
            'scope' => $this->setting($connection, 'scope'),
            'state' => $state,
            ...config()->array("calendar.{$connection->provider->value}.authorize_parameters"),
        ]);

        return $this->endpoint($connection, 'authorize_url').'?'.$query;
    }

    /**
     * Trades the code from the consent page for the refresh token.
     *
     * @throws CalendarAccessLostException
     * @throws CalendarSyncFailedException
     */
    public function exchangeCode(CalendarConnection $connection, string $code): string
    {
        $tokens = $this->requestTokens($connection, [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri($connection->provider),
        ]);

        $refreshToken = $tokens->json('refresh_token');

        if (! is_string($refreshToken) || $refreshToken === '') {
            throw CalendarSyncFailedException::becauseAnswerWasIncomplete();
        }

        $this->rememberAccessToken($connection, $tokens);

        return $refreshToken;
    }

    /**
     * A valid access token, fetched with the refresh token when the last one expired.
     *
     * @throws CalendarAccessLostException
     * @throws CalendarSyncFailedException
     */
    public function fetchAccessToken(CalendarConnection $connection): string
    {
        $cached = Cache::get($this->cacheKey($connection));

        if (is_string($cached)) {
            return Crypt::decryptString($cached);
        }

        if ($connection->refresh_token === null) {
            throw CalendarAccessLostException::becauseAccessWasRevoked();
        }

        $tokens = $this->requestTokens($connection, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $connection->refresh_token,
        ]);

        $this->keepRotatedRefreshToken($connection, $tokens);

        return $this->rememberAccessToken($connection, $tokens);
    }

    public function forgetAccessToken(CalendarConnection $connection): void
    {
        Cache::forget($this->cacheKey($connection));
    }

    /**
     * @param  array<string, string>  $grant
     */
    private function requestTokens(CalendarConnection $connection, array $grant): Response
    {
        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(config()->integer('calendar.timeout_seconds'))
                ->post($this->endpoint($connection, 'token_url'), [
                    'client_id' => $connection->client_id,
                    'client_secret' => $connection->client_secret,
                    ...$grant,
                ]);
        } catch (ConnectionException) {
            throw CalendarSyncFailedException::becauseServerDidNotAnswer();
        }

        return $this->ensureTokensWereIssued($response);
    }

    /**
     * "invalid_grant" means the consent is gone, "invalid_client" that the
     * client secret is wrong or has expired. Neither heals by trying again.
     */
    private function ensureTokensWereIssued(Response $response): Response
    {
        if ($response->successful() && is_string($response->json('access_token'))) {
            return $response;
        }

        throw match ($response->json('error')) {
            'invalid_grant' => CalendarAccessLostException::becauseAccessWasRevoked(),
            'invalid_client', 'unauthorized_client' => CalendarAccessLostException::becauseCredentialsWereRejected(),
            default => $response->successful()
                ? CalendarSyncFailedException::becauseAnswerWasIncomplete()
                : CalendarSyncFailedException::becauseOfStatus($response->status()),
        };
    }

    /**
     * Microsoft answers a refresh with a new refresh token and asks to use it
     * from then on. Google keeps the old one and sends none.
     */
    private function keepRotatedRefreshToken(CalendarConnection $connection, Response $tokens): void
    {
        $rotated = $tokens->json('refresh_token');

        if (is_string($rotated) && $rotated !== '' && $rotated !== $connection->refresh_token) {
            $connection->update(['refresh_token' => $rotated]);
        }
    }

    /**
     * The cache is a database table here, so the token is encrypted like the
     * other secrets.
     */
    private function rememberAccessToken(CalendarConnection $connection, Response $tokens): string
    {
        $accessToken = $tokens->json('access_token');
        $lifetime = (int) $tokens->json('expires_in', 0) - self::EXPIRY_MARGIN_SECONDS;

        if ($lifetime > 0) {
            Cache::put($this->cacheKey($connection), Crypt::encryptString($accessToken), $lifetime);
        }

        return $accessToken;
    }

    private function endpoint(CalendarConnection $connection, string $name): string
    {
        $tenant = $connection->tenant ?? config()->string('calendar.outlook.default_tenant');

        return str_replace('{tenant}', rawurlencode($tenant), $this->setting($connection, $name));
    }

    private function setting(CalendarConnection $connection, string $name): string
    {
        return config()->string("calendar.{$connection->provider->value}.{$name}");
    }

    private function cacheKey(CalendarConnection $connection): string
    {
        return "calendar-access-token:{$connection->id}";
    }
}
