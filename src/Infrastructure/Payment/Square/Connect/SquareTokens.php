<?php

/**
 * Square access tokens of connected sellers.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square\Connect;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsRepository;
use AmeliaStay\Infrastructure\Payment\Connect\GatewaySecretEncryptor;
use RuntimeException;
/**
 * Turns a stored connection into a usable access token, refreshes it and revokes it.
 *
 * Square access tokens last 30 days. The middleware that issued a connection decrypts
 * its tokens and refreshes them, and only for this site. A decrypted access token is
 * cached for a day, encrypted with this site's key, under a key derived from its cipher,
 * so a refreshed or replaced connection never reads an old token.
 */
class SquareTokens
{
    /**
     * @var SquareMiddleware
     */
    private \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareMiddleware $middleware;
    /**
     * @var GatewaySecretEncryptor
     */
    private GatewaySecretEncryptor $encryptor;
    /**
     * @var GatewaySettingsRepository
     */
    private GatewaySettingsRepository $repository;
    /**
     * Revoked at Square, or nothing left to revoke.
     */
    public const DISCONNECTED = 'disconnected';
    /**
     * Square refused or the token could not be read; the seller may still list the app.
     */
    public const NOT_BOUND = 'not_bound';
    /**
     * The middleware could not be reached; nothing changed.
     */
    public const FAILED = 'failed';
    /**
     * Transient prefix of cached access tokens.
     */
    private const CACHE_PREFIX = 'ameliastay_square_token_';
    /**
     * Seconds a decrypted access token is cached (a day).
     */
    private const CACHE_TTL = 86400;
    /**
     * Refresh when the access token expires within this many seconds (a week).
     */
    private const REFRESH_WINDOW = 604800;
    /**
     * Connections refreshed during this request, by their old access cipher, so the callers
     * that still hold the old connection do not refresh again.
     *
     * @var array<string, array{token: string, connection: SquareConnection}>
     */
    private array $refreshed = array();
    /**
     * Whether the last middleware call failed in transit (unreachable, 5xx or rate limited),
     * rather than being refused.
     *
     * @var bool
     */
    private bool $unreachable = \false;
    /**
     * Constructor.
     *
     * @param SquareMiddleware          $middleware Middleware of each environment.
     * @param GatewaySecretEncryptor    $encryptor  Encrypts cached tokens with this site's key.
     * @param GatewaySettingsRepository $repository Stores refreshed tokens on the property.
     */
    public function __construct(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareMiddleware $middleware, GatewaySecretEncryptor $encryptor, GatewaySettingsRepository $repository)
    {
        $this->middleware = $middleware;
        $this->encryptor = $encryptor;
        $this->repository = $repository;
    }
    /**
     * Access token of a connection, refreshed when it is about to expire.
     *
     * @param SquareConnection $connection Stored connection.
     * @return array{token: string, connection: SquareConnection}|null The token and the connection it belongs to; null when it cannot be read.
     *
     * @phpstan-impure Calls the middleware and records whether it was reachable.
     */
    public function token(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection): ?array
    {
        if (isset($this->refreshed[$connection->access_token])) {
            return $this->refreshed[$connection->access_token];
        }
        if ($connection->expires_within(self::REFRESH_WINDOW, \time())) {
            $refreshed = $this->refresh($connection);
            if (null !== $refreshed || $connection->expires_within(0, \time())) {
                return $refreshed;
            }
        }
        $cached = $this->cached($connection);
        if (null !== $cached) {
            return array('token' => $cached, 'connection' => $connection);
        }
        $plain = $this->decrypt($connection);
        if (null === $plain) {
            return null;
        }
        $this->remember($connection, $plain['access_token']);
        return array('token' => $plain['access_token'], 'connection' => $connection);
    }
    /**
     * Get new tokens from the middleware and store them on the property.
     *
     * @param SquareConnection $connection Stored connection.
     * @return array{token: string, connection: SquareConnection}|null Null when Square or the middleware refused.
     */
    public function refresh(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection): ?array
    {
        $plain = $this->decrypt($connection);
        if (null === $plain) {
            return null;
        }
        $response = $this->middleware->client($connection->test_mode)->post('square/refresh', array('refresh_token' => $plain['refresh_token']));
        $this->unreachable = self::in_transit($response['status']);
        $result = $response['body']['result'] ?? null;
        $fields = array('access_token', 'refresh_token', 'decrypted_access_token');
        if (200 !== $response['status'] || !\is_array($result) || !self::strings($result, $fields)) {
            return null;
        }
        $refreshed = $connection->with_tokens($result['access_token'], $result['refresh_token'], \AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection::expiry($result['expires_at'] ?? null));
        // Only while the property still holds this connection: a reconnect in the meantime keeps the newer seller.
        $written = $this->repository->update_if($connection->property_id, array('square_access_token' => $refreshed->access_token, 'square_refresh_token' => $refreshed->refresh_token, 'square_token_expires_at' => '' === $refreshed->expires_at ? null : $refreshed->expires_at), array('square_access_token' => $connection->access_token));
        if (0 === $written) {
            return null;
        }
        if (null === $written) {
            // Not stored: this request may use the token, the next one refreshes again.
            return array('token' => $result['decrypted_access_token'], 'connection' => $refreshed);
        }
        $this->forget($connection);
        $this->remember($refreshed, $result['decrypted_access_token']);
        return $this->supersede($connection, array('token' => $result['decrypted_access_token'], 'connection' => $refreshed));
    }
    /**
     * Point the replaced connection, and every older one that already pointed to it, at its successor,
     * so a caller still holding any of them gets the latest tokens.
     *
     * @param SquareConnection                                   $connection Connection that was refreshed.
     * @param array{token: string, connection: SquareConnection} $successor  Its new token and connection.
     * @return array{token: string, connection: SquareConnection} The successor.
     */
    private function supersede(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection, array $successor): array
    {
        foreach ($this->refreshed as $old => $alias) {
            if ($alias['connection']->access_token === $connection->access_token) {
                $this->refreshed[$old] = $successor;
            }
        }
        $this->refreshed[$connection->access_token] = $successor;
        return $successor;
    }
    /**
     * Cache an access token handed over with a new connection, so it is not decrypted again.
     *
     * @param SquareConnection $connection Connection.
     * @param string           $token      Plain access token.
     */
    public function remember(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection, string $token): void
    {
        \set_transient($this->cache_key($connection), $this->encryptor->encrypt($token), self::CACHE_TTL);
    }
    /**
     * Revoke the app's access to the seller.
     *
     * Square revokes every token the app holds for the seller, so callers must make sure no
     * other property still uses the seller.
     *
     * @param SquareConnection $connection Connection.
     * @return string DISCONNECTED, NOT_BOUND or FAILED.
     */
    public function revoke(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection): string
    {
        $this->unreachable = \false;
        $token = $this->token($connection);
        if (null === $token) {
            // The middleware could not be reached: keep the connection so the admin can retry.
            if ($this->unreachable) {
                return self::FAILED;
            }
            $this->forget($connection);
            return self::NOT_BOUND;
        }
        $status = $this->middleware->client($connection->test_mode)->post('square/revoke', array('access_token' => $token['token']))['status'];
        if (0 === $status) {
            return self::FAILED;
        }
        $this->forget($token['connection']);
        return 200 === $status ? self::DISCONNECTED : self::NOT_BOUND;
    }
    /**
     * Drop the cached access token of a connection.
     *
     * @param SquareConnection $connection Connection.
     */
    public function forget(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection): void
    {
        \delete_transient($this->cache_key($connection));
    }
    /**
     * Plain tokens of a connection, from the middleware that issued it.
     *
     * @param SquareConnection $connection Connection.
     * @return array{access_token: string, refresh_token: string}|null
     */
    private function decrypt(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection): ?array
    {
        $response = $this->middleware->client($connection->test_mode)->post('square/decrypt', $connection->middleware_fields());
        $this->unreachable = self::in_transit($response['status']);
        $result = $response['body']['result'] ?? null;
        if (200 !== $response['status'] || !\is_array($result) || !self::strings($result, array('access_token', 'refresh_token'))) {
            return null;
        }
        return array('access_token' => $result['access_token'], 'refresh_token' => $result['refresh_token']);
    }
    /**
     * Cached access token, when there is a readable one.
     *
     * @param SquareConnection $connection Connection.
     */
    private function cached(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection): ?string
    {
        $cached = \get_transient($this->cache_key($connection));
        if (!\is_string($cached) || '' === $cached) {
            return null;
        }
        try {
            $token = $this->encryptor->decrypt($cached);
        } catch (RuntimeException $exception) {
            return null;
        }
        return '' === $token ? null : $token;
    }
    /**
     * Cache key of a connection's access token.
     *
     * @param SquareConnection $connection Connection.
     */
    private function cache_key(\AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection $connection): string
    {
        return self::CACHE_PREFIX . \substr(\sha1($connection->access_token), 0, 16);
    }
    /**
     * Whether a status means the call failed in transit rather than being refused.
     *
     * @param int $status HTTP status; 0 when the middleware could not be reached.
     */
    private static function in_transit(int $status): bool
    {
        return 0 === $status || 429 === $status || $status >= 500;
    }
    /**
     * Whether every field is a non-empty string.
     *
     * @param array<string, mixed> $data   Data.
     * @param string[]             $fields Field names.
     */
    private static function strings(array $data, array $fields): bool
    {
        foreach ($fields as $field) {
            if (!\is_string($data[$field] ?? null) || '' === $data[$field]) {
                return \false;
            }
        }
        return \true;
    }
}
