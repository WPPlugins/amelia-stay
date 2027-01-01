<?php

/**
 * Rate-limit bucket cleanup task (AMST-227).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Scheduler\Tasks;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimitCleaner;
/**
 * Hourly removal of the rate-limit records public REST requests leave in wp_options.
 *
 * The limiter stores one option per client IP and endpoint. Without this task
 * the options of clients that never return would stay forever.
 */
final class RateLimitCleanupTask extends AbstractScheduledTask
{
    /**
     * @var RateLimitCleaner|null
     */
    private ?RateLimitCleaner $cleaner = null;
    /**
     * Cron hook name.
     */
    public const HOOK = 'ameliastay_task_rate_limit_cleanup';
    /**
     * Constructor.
     *
     * @param RateLimitCleaner|null $cleaner Cleaner to run; built on first run when omitted, so the registry can create the task before WordPress has loaded.
     */
    public function __construct(?RateLimitCleaner $cleaner = null)
    {
        $this->cleaner = $cleaner;
    }
    /**
     * Returns the rate-limit cleanup cron hook name.
     */
    public function get_hook(): string
    {
        return self::HOOK;
    }
    /**
     * Returns the hourly recurrence key.
     */
    public function get_schedule(): string
    {
        return 'hourly';
    }
    /**
     * Returns the lock stale threshold in seconds.
     */
    public function get_lock_ttl(): int
    {
        return 300;
    }
    /**
     * Returns the admin-facing task title.
     */
    public function get_label(): string
    {
        return \__('Rate limit cleanup', 'amelia-stay');
    }
    /**
     * Returns the admin-facing task description.
     */
    public function get_description(): string
    {
        return \__('Delete expired request rate-limit records of the public booking API.', 'amelia-stay');
    }
    /**
     * Deletes expired buckets; one run examines a bounded number of records.
     */
    public function run(): void
    {
        $this->cleaner ??= new RateLimitCleaner();
        $this->cleaner->clean();
    }
}
