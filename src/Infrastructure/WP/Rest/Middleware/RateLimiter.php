<?php

/**
 * REST API rate limiter.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Middleware;

defined( 'ABSPATH' ) || exit;

use WP_Error;
use WP_REST_Response;
/**
 * IP-based rate limiter backed by wp_options for concurrency safety.
 *
 * Each bucket is one option holding a hit counter, the window start and the
 * expiry timestamp. Updates are guarded with a lightweight option-based
 * mutex so concurrent requests cannot race the hit increment logic.
 *
 * Buckets of clients that never return are removed by {@see RateLimitCleaner},
 * which {@see \AmeliaStay\Infrastructure\Scheduler\Tasks\RateLimitCleanupTask}
 * runs from WP-Cron. The cleaner finds buckets by their option-name prefix, so
 * the request path keeps no list of bucket names.
 */
final class RateLimiter implements \AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiterInterface
{
    /**
     * Option-name prefix shared by every bucket and bucket lock.
     */
    public const OPTION_PREFIX = 'ameliastay_rl_';
    /**
     * Option-name suffix of a bucket's mutex.
     */
    public const LOCK_SUFFIX = '_lock';
    /**
     * Window assumed for a stored record without an expiry when deciding whether it is obsolete.
     */
    private const LEGACY_RECORD_WINDOW = 120;
    /**
     * Client IP resolver.
     *
     * @var ClientIpResolver
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Middleware\ClientIpResolver $client_ip_resolver;
    /**
     * Constructor.
     *
     * @param ClientIpResolver|null $client_ip_resolver Client IP resolver.
     */
    public function __construct(?\AmeliaStay\Infrastructure\WP\Rest\Middleware\ClientIpResolver $client_ip_resolver = null)
    {
        $this->client_ip_resolver = $client_ip_resolver ?? new \AmeliaStay\Infrastructure\WP\Rest\Middleware\ClientIpResolver();
    }
    /**
     * Check whether the current request is allowed under the rate limit.
     *
     * Builds the bucket key from the client IP and endpoint identifier,
     * applies the configurable limit/window filters, and returns true
     * or a 429 WP_Error.
     *
     * @param string $endpoint_key Unique key for the endpoint being limited.
     *
     * @return true|WP_Error
     */
    public function check_request(string $endpoint_key = 'default')
    {
        $ip = $this->get_client_ip();
        $key = self::OPTION_PREFIX . $endpoint_key . '_' . md5($ip);
        /**
         * Filter the rate limit for public endpoints.
         *
         * @param int    $limit        Maximum requests per window.
         * @param string $endpoint_key The endpoint identifier.
         */
        $limit = (int) \apply_filters('ameliastay_rate_limit', 60, $endpoint_key);
        /**
         * Filter the rate limit window in seconds.
         *
         * @param int    $window       Window duration in seconds.
         * @param string $endpoint_key The endpoint identifier.
         */
        $window = (int) \apply_filters('ameliastay_rate_window', 60, $endpoint_key);
        if (!$this->is_allowed($key, $limit, $window)) {
            return new WP_Error('ameliastay_rate_limit_exceeded', \__('Too many requests. Please try again later.', 'amelia-stay'), array('status' => 429, 'retry_after' => $this->get_reset_time($key, $window)));
        }
        return \true;
    }
    /**
     * Best-effort client IP extraction.
     *
     * @return string
     */
    public function get_client_ip(): string
    {
        return $this->client_ip_resolver->get_client_ip();
    }
    /**
     * Return proxy IPs that are trusted to forward real client IP headers.
     *
     * @return string[]
     */
    public function get_trusted_proxies(): array
    {
        return $this->client_ip_resolver->get_trusted_proxies();
    }
    /**
     * Check whether the caller is within the rate limit and record the hit.
     *
     * @param string $key    Unique rate-limit bucket key.
     * @param int    $limit  Maximum requests per window.
     * @param int    $window Window duration in seconds.
     *
     * @return bool True when the request is allowed.
     */
    public function is_allowed(string $key, int $limit, int $window): bool
    {
        $lock_key = $this->get_lock_key($key);
        if (!$this->acquire_lock($lock_key)) {
            // Fail closed if we cannot safely update shared rate-limit state.
            return \false;
        }
        try {
            $record = $this->get_record($key);
            $now = \time();
            if (null === $record || $this->is_record_expired($record, $now, $window)) {
                $this->set_record($key, array('hits' => 1, 'start' => $now, 'expires_at' => $now + $window), $window);
                return \true;
            }
            if ($record['hits'] >= $limit) {
                return \false;
            }
            $this->set_record($key, array('hits' => $record['hits'] + 1, 'start' => $record['start'], 'expires_at' => $record['expires_at'] ?? $record['start'] + $window), $window);
            return \true;
        } finally {
            $this->release_lock($lock_key);
        }
    }
    /**
     * Return how many requests remain in the current window.
     *
     * @param string $key    Unique rate-limit bucket key.
     * @param int    $limit  Maximum requests per window.
     * @param int    $window Window duration in seconds.
     *
     * @return int
     */
    public function get_remaining(string $key, int $limit, int $window): int
    {
        $record = $this->get_record($key);
        $now = \time();
        if (null === $record || $this->is_record_expired($record, $now, $window)) {
            return $limit;
        }
        return \max(0, $limit - $record['hits']);
    }
    /**
     * Return the number of seconds until the current window resets.
     *
     * @param string $key    Unique rate-limit bucket key.
     * @param int    $window Window duration in seconds.
     *
     * @return int Seconds until reset, or 0 if no active window.
     */
    public function get_reset_time(string $key, int $window): int
    {
        $record = $this->get_record($key);
        if (null === $record) {
            return 0;
        }
        $expires_at = $this->get_record_expires_at($record, $window);
        return \max(0, $expires_at - \time());
    }
    /**
     * Add standard rate-limit headers to a REST response.
     *
     * @param WP_REST_Response $response REST response object.
     * @param string           $key      Unique rate-limit bucket key.
     * @param int              $limit    Maximum requests per window.
     * @param int              $window   Window duration in seconds.
     *
     * @return WP_REST_Response
     */
    public function add_rate_limit_headers(WP_REST_Response $response, string $key, int $limit, int $window): WP_REST_Response
    {
        $response->header('X-RateLimit-Limit', (string) $limit);
        $response->header('X-RateLimit-Remaining', (string) $this->get_remaining($key, $limit, $window));
        $response->header('X-RateLimit-Reset', (string) $this->get_reset_time($key, $window));
        return $response;
    }
    // -------------------------------------------------------------------------
    // Storage
    // -------------------------------------------------------------------------
    /**
     * Build mutex option key for a rate-limit bucket.
     *
     * @param string $key Rate-limit bucket key.
     *
     * @return string
     */
    private function get_lock_key(string $key): string
    {
        return $key . self::LOCK_SUFFIX;
    }
    /**
     * Acquire a best-effort mutex to serialize updates per bucket key.
     *
     * @param string $lock_key       Mutex option key.
     * @param int    $wait_timeout   Maximum seconds to wait for lock.
     * @param int    $stale_timeout  Lock age after which it is treated as stale.
     *
     * @return bool True when lock acquired.
     */
    private function acquire_lock(string $lock_key, int $wait_timeout = 2, int $stale_timeout = 5): bool
    {
        $started_at = \time();
        do {
            if (\add_option($lock_key, (string) $started_at, '', \false)) {
                return \true;
            }
            $lock_started_at = (int) \get_option($lock_key, 0);
            if (0 !== $lock_started_at && \time() - $lock_started_at > $stale_timeout) {
                \delete_option($lock_key);
                continue;
            }
            \usleep(20000);
        } while (\time() - $started_at < $wait_timeout);
        return \false;
    }
    /**
     * Release previously acquired mutex key.
     *
     * @param string $lock_key Mutex option key.
     */
    private function release_lock(string $lock_key): void
    {
        \delete_option($lock_key);
    }
    /**
     * Read a rate-limit record from wp_options.
     *
     * @param string $key Option key.
     *
     * @return array{hits: int, start: int, expires_at?: int}|null
     */
    private function get_record(string $key): ?array
    {
        return $this->parse_record(\get_option($key, null));
    }
    /**
     * Normalise a stored option value into a rate-limit record.
     *
     * @param mixed $stored Stored option value, or null when the option does not exist.
     *
     * @return array{hits: int, start: int, expires_at?: int}|null Null when the value is not a record.
     */
    private function parse_record($stored): ?array
    {
        if (\is_string($stored)) {
            $stored = \json_decode($stored, \true);
        }
        if (!\is_array($stored) || !isset($stored['hits'], $stored['start'])) {
            return null;
        }
        $record = array('hits' => (int) $stored['hits'], 'start' => (int) $stored['start']);
        if (isset($stored['expires_at'])) {
            $record['expires_at'] = (int) $stored['expires_at'];
        }
        return $record;
    }
    /**
     * Persist a rate-limit record.
     *
     * Uses INSERT ... ON DUPLICATE KEY UPDATE for atomicity.
     *
     * @param string                                         $key    Option key.
     * @param array{hits: int, start: int, expires_at?: int} $record Record data.
     * @param int                                            $window Window seconds.
     */
    private function set_record(string $key, array $record, int $window): void
    {
        if (!isset($record['expires_at'])) {
            $record['expires_at'] = (int) $record['start'] + $window;
        }
        $record = array('hits' => (int) $record['hits'], 'start' => (int) $record['start'], 'expires_at' => (int) $record['expires_at']);
        \update_option($key, $record, \false);
    }
    /**
     * Whether a stored bucket value is no longer needed.
     *
     * True when the record's window has ended, and also when the value is not
     * a readable record at all: the limiter already treats such a value as
     * absent. Used by {@see RateLimitCleaner} to decide what to delete.
     *
     * @param mixed $stored Stored option value.
     * @param int   $now    Current unix timestamp.
     */
    public function is_stored_value_obsolete($stored, int $now): bool
    {
        $record = $this->parse_record($stored);
        return null === $record || $this->is_record_expired($record, $now, self::LEGACY_RECORD_WINDOW);
    }
    /**
     * Determine whether a record is expired.
     *
     * @param array{hits: int, start: int, expires_at?: int} $record Rate-limit record.
     * @param int                                            $now    Current unix timestamp.
     * @param int                                            $window Window duration in seconds.
     */
    private function is_record_expired(array $record, int $now, int $window): bool
    {
        return $now >= $this->get_record_expires_at($record, $window);
    }
    /**
     * Resolve a record's expiry timestamp.
     *
     * @param array{hits: int, start: int, expires_at?: int} $record Rate-limit record.
     * @param int                                            $window Window duration in seconds.
     */
    private function get_record_expires_at(array $record, int $window): int
    {
        if (isset($record['expires_at'])) {
            return (int) $record['expires_at'];
        }
        return (int) $record['start'] + $window;
    }
}
