<?php

/**
 * Email queue drain task (AMST-21).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Scheduler\Tasks;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Email\EmailQueueProcessor;
use AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask;
use AmeliaStay\Infrastructure\Scheduler\TaskRegistry;
use Throwable;
/**
 * Processes the outbound email queue on a five-minute cadence.
 */
final class EmailQueueTask extends AbstractScheduledTask
{
    /**
     * Default overlap lock TTL for queue drains (seconds).
     *
     * Long email batches can exceed one minute, so we keep a wider safety
     * window to avoid a second cron worker taking over mid-drain.
     */
    private const DEFAULT_LOCK_TTL_SECONDS = 600;
    /**
     * Returns the email queue cron hook name.
     */
    public function get_hook(): string
    {
        return 'ameliastay_task_email_queue';
    }
    /**
     * Returns the five-minute custom recurrence slug.
     */
    public function get_schedule(): string
    {
        return TaskRegistry::CRON_INTERVAL_FIVE_MINUTES;
    }
    /**
     * Returns the lock stale threshold in seconds.
     */
    public function get_lock_ttl(): int
    {
        $ttl = (int) \apply_filters('ameliastay_email_queue_lock_ttl', self::DEFAULT_LOCK_TTL_SECONDS);
        if ($ttl < 60) {
            return 60;
        }
        return $ttl;
    }
    /**
     * Returns the admin-facing task title.
     */
    public function get_label(): string
    {
        return \__('Email queue', 'amelia-stay');
    }
    /**
     * Returns the admin-facing task description.
     */
    public function get_description(): string
    {
        return \__('Send pending transactional emails from the queue.', 'amelia-stay');
    }
    /**
     * Drains pending rows via the DI container.
     *
     * @throws Throwable When queue processing fails after logging.
     */
    public function run(): void
    {
        try {
            $container = ContainerFactory::get_container();
            $processor = $container->get(EmailQueueProcessor::class);
            $processor->run();
        } catch (Throwable $exception) {
            \wp_trigger_error(__METHOD__, \__('Amelia Stay: email queue processing failed', 'amelia-stay'));
            throw $exception;
        }
    }
}
