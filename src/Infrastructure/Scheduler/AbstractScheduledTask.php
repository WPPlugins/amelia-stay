<?php

/**
 * Base class for WP-Cron tasks with overlap protection and execution logging.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Scheduler;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Logger\LogSanitizer;
use Throwable;
/**
 * Mutex uses a dedicated wp_options row (Unix timestamp), same stale pattern as
 * {@see \AmeliaStay\Infrastructure\Persistence\Schema\SchemaManager::acquire_lock()}:
 * {@see get_lock_ttl()} is both the stale threshold after a hard crash (no `finally`)
 * and the expected maximum runtime for a healthy run.
 */
abstract class AbstractScheduledTask
{
    /**
     * Prefix of the per-task lock option; the hook name follows.
     */
    public const LOCK_OPTION_PREFIX = 'ameliastay_lock_';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_COMPLETED_WITH_ERRORS = 'completed_with_errors';
    public const STATUS_FAILED = 'failed';
    /**
     * Number of item failures in the current run.
     *
     * @var int
     */
    private int $failed_items = 0;
    /**
     * Sanitized first item error in the current run.
     *
     * @var string|null
     */
    private ?string $first_item_error = null;
    /**
     * WordPress option: task enabled (default true when absent).
     */
    protected function enabled_option_name(): string
    {
        return 'ameliastay_task_enabled_' . $this->get_hook();
    }
    /**
     * WordPress option: exclusive lock timestamp.
     */
    protected function lock_option_name(): string
    {
        return self::LOCK_OPTION_PREFIX . $this->get_hook();
    }
    /**
     * WordPress option: last execution log (array payload).
     */
    protected function log_option_name(): string
    {
        return 'ameliastay_task_log_' . $this->get_hook();
    }
    /**
     * Unique WP action hook for this task.
     */
    abstract public function get_hook(): string;
    /**
     * WP-Cron recurrence slug (core or custom via {@see cron_schedules}).
     */
    abstract public function get_schedule(): string;
    /**
     * Stale lock threshold in seconds (crash recovery and overlap guard).
     */
    abstract public function get_lock_ttl(): int;
    /**
     * Task body; invoked only when lock is held.
     */
    abstract public function run(): void;
    /**
     * Human-readable task name for admin surfaces.
     */
    abstract public function get_label(): string;
    /**
     * One-line explanation of what the task does.
     */
    abstract public function get_description(): string;
    /**
     * First timestamp passed to {@see wp_schedule_event()} for this task.
     */
    public function get_first_scheduled_timestamp(): int
    {
        return \time();
    }
    /**
     * Whether this task may run (option {@see enabled_option_name()}, default true).
     */
    public function is_enabled(): bool
    {
        $raw = \get_option($this->enabled_option_name(), \true);
        if (\false === $raw || '0' === $raw || 0 === $raw || 'false' === $raw) {
            return \false;
        }
        return (bool) $raw;
    }
    /**
     * Persist the enabled flag (admin settings). {@see is_enabled()} reads it back.
     *
     * @param bool $enabled Whether the task may run.
     */
    public function set_enabled(bool $enabled): void
    {
        \update_option($this->enabled_option_name(), $enabled ? '1' : '0', \false);
    }
    /**
     * Last execution log written by {@see execute()}, or null when the task never ran.
     *
     * @return array{last_run_at: string, duration_ms: int, status: string, error_message: string|null, failed_items: int}|null
     */
    public function get_last_execution_log(): ?array
    {
        $raw = \get_option($this->log_option_name(), null);
        if (!\is_array($raw) || !isset($raw['last_run_at'], $raw['status'])) {
            return null;
        }
        return array('last_run_at' => (string) $raw['last_run_at'], 'duration_ms' => (int) ($raw['duration_ms'] ?? 0), 'status' => (string) $raw['status'], 'error_message' => isset($raw['error_message']) ? (string) $raw['error_message'] : null, 'failed_items' => \max(0, (int) ($raw['failed_items'] ?? 0)));
    }
    /**
     * WP-Cron callback: optional lock, run, log, always release lock on completion path.
     */
    final public function execute(): void
    {
        if (!$this->is_enabled()) {
            return;
        }
        if (!$this->acquire_task_lock()) {
            return;
        }
        $this->failed_items = 0;
        $this->first_item_error = null;
        $started = \microtime(\true);
        try {
            $this->run();
            $status = $this->failed_items > 0 ? self::STATUS_COMPLETED_WITH_ERRORS : self::STATUS_SUCCESS;
            $error = $this->first_item_error;
        } catch (Throwable $exception) {
            $status = self::STATUS_FAILED;
            $error = $this->sanitize_log_message($exception->getMessage());
        } finally {
            $this->release_task_lock();
        }
        $duration_ms = (int) \round((\microtime(\true) - $started) * 1000.0);
        $this->write_execution_log($status, $duration_ms, $error, $this->failed_items);
    }
    /**
     * Count an item failure while allowing the rest of the batch to run.
     *
     * @param Throwable $error Item exception.
     */
    protected function record_item_failure(Throwable $error): void
    {
        ++$this->failed_items;
        $this->first_item_error ??= $this->sanitize_log_message($error->getMessage());
    }
    /**
     * Try to acquire the task lock; stale locks are taken over like schema migrations.
     */
    protected function acquire_task_lock(): bool
    {
        $key = $this->lock_option_name();
        $ttl = $this->get_lock_ttl();
        if (1 > $ttl) {
            $ttl = 1;
        }
        $now = (string) \time();
        if (\add_option($key, $now, '', \false)) {
            return \true;
        }
        $raw = \get_option($key, '0');
        $lock_time = \is_numeric($raw) ? (int) $raw : 0;
        if ($lock_time <= 0 || \time() - $lock_time >= $ttl) {
            \update_option($key, $now, \false);
            return \true;
        }
        return \false;
    }
    /**
     * Deletes the lock option after a normal or exceptional run.
     */
    protected function release_task_lock(): void
    {
        \delete_option($this->lock_option_name());
    }
    /**
     * Persists last run metadata to wp_options.
     *
     * @param string      $status        Run result: success, completed_with_errors or failed.
     * @param int         $duration_ms   Wall duration in milliseconds.
     * @param string|null $error_message Failure message or null on success.
     * @param int         $failed_items  Number of item failures.
     */
    protected function write_execution_log(string $status, int $duration_ms, ?string $error_message, int $failed_items = 0): void
    {
        $payload = array('last_run_at' => \gmdate('c'), 'duration_ms' => $duration_ms, 'status' => $status, 'error_message' => $error_message, 'failed_items' => $failed_items);
        \update_option($this->log_option_name(), $payload, \false);
    }
    /**
     * Normalizes exception text for safe storage in options.
     *
     * @param string $message Raw exception message.
     */
    protected function sanitize_log_message(string $message): string
    {
        $redacted = (new LogSanitizer())->sanitize_message(\wp_strip_all_tags($message));
        return \mb_substr($redacted, 0, 500, 'UTF-8');
    }
}
