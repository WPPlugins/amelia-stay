<?php

/**
 * Removes rate-limit options that are no longer needed.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Middleware;

defined( 'ABSPATH' ) || exit;

/**
 * Deletes expired rate-limit buckets and abandoned bucket locks from wp_options.
 *
 * {@see RateLimiter} stores one option per client IP and endpoint and never
 * deletes it on the request path. This class walks those options by their
 * name prefix, so no list of bucket names has to be kept, and examines a
 * bounded number per call: a site with a large backlog is drained over
 * successive runs instead of in one long one.
 *
 * Each delete is conditional on the value that was read, so a bucket a
 * request has updated in the meantime (a new window, one more hit) is kept.
 */
final class RateLimitCleaner
{
    /**
     * Default cap on the stored options one {@see clean()} call examines.
     */
    public const MAX_OPTIONS = 5000;
    /**
     * Options fetched per query.
     */
    private const BATCH_SIZE = 500;
    /**
     * Age after which a lock that no request released is deleted.
     */
    private const ABANDONED_LOCK_SECONDS = 60;
    /**
     * Limiter that knows the stored record format.
     *
     * @var RateLimiter
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter $rate_limiter;
    /**
     * Bulk access to the stored options.
     *
     * @var RateLimitOptionStoreInterface
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimitOptionStoreInterface $option_store;
    /**
     * Constructor.
     *
     * @param RateLimiter|null                   $rate_limiter Limiter that knows the stored record format.
     * @param RateLimitOptionStoreInterface|null $option_store Bulk access to the stored options.
     */
    public function __construct(?\AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter $rate_limiter = null, ?\AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimitOptionStoreInterface $option_store = null)
    {
        $this->rate_limiter = $rate_limiter ?? new \AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter();
        $this->option_store = $option_store ?? new \AmeliaStay\Infrastructure\WP\Rest\Middleware\WpdbRateLimitOptionStore();
    }
    /**
     * Delete expired buckets and abandoned locks.
     *
     * Rows under the prefix that are not a readable bucket (including the
     * bucket-name index older versions kept) are deleted too.
     *
     * @param int $max_options Maximum number of stored options to examine.
     *
     * @return int Number of options deleted.
     */
    public function clean(int $max_options = self::MAX_OPTIONS): int
    {
        $now = \time();
        $deleted = 0;
        $examined = 0;
        $after = '';
        while ($examined < $max_options) {
            $limit = \min(self::BATCH_SIZE, $max_options - $examined);
            $rows = $this->option_store->rows_after(\AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter::OPTION_PREFIX, $after, $limit);
            foreach ($rows as $name => $raw_value) {
                $after = (string) $name;
                $deleted += (int) $this->delete_if_obsolete($after, $raw_value, $now);
            }
            $examined += \count($rows);
            if (\count($rows) < $limit) {
                break;
            }
        }
        return $deleted;
    }
    /**
     * Delete one stored option when it is an expired bucket or an abandoned lock.
     *
     * @param string $name      Option name under the rate-limit prefix.
     * @param string $raw_value Raw stored value.
     * @param int    $now       Current unix timestamp.
     *
     * @return bool True when the option was deleted.
     */
    private function delete_if_obsolete(string $name, string $raw_value, int $now): bool
    {
        if (!$this->is_obsolete($name, $raw_value, $now)) {
            return \false;
        }
        return $this->option_store->delete_unchanged($name, $raw_value);
    }
    /**
     * Whether a stored option is an abandoned lock or a bucket that is no longer needed.
     *
     * A lock holds the unix time it was taken; requests hold one for
     * milliseconds, so an old one belongs to a request that died.
     *
     * @param string $name      Option name under the rate-limit prefix.
     * @param string $raw_value Raw stored value.
     * @param int    $now       Current unix timestamp.
     */
    private function is_obsolete(string $name, string $raw_value, int $now): bool
    {
        if (substr_compare($name, \AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter::LOCK_SUFFIX, -strlen(\AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiter::LOCK_SUFFIX)) === 0) {
            return $now - (int) $raw_value > self::ABANDONED_LOCK_SECONDS;
        }
        return $this->rate_limiter->is_stored_value_obsolete(\maybe_unserialize($raw_value), $now);
    }
}
