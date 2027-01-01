<?php

/**
 * Processes pending rows in amst_email_queue (cron-driven).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Email\Port\EmailQueueRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/**
 * Drains due queue rows and dispatches via {@see EmailService::send()}.
 *
 * It reads the rows of the registered email types ({@see QueuedEmailTypes}). Rows of a type
 * nobody registered are not its business; the code that owns such a type decides about them,
 * on {@see EmailQueueProcessor::BEFORE_RUN_HOOK} once it is registered.
 */
final class EmailQueueProcessor
{
    /** Action fired before due rows are read, so the owner of an email type can update its rows. */
    public const BEFORE_RUN_HOOK = 'ameliastay_before_email_queue_run';
    /**
     * Queue persistence.
     *
     * @var EmailQueueRepositoryInterface
     */
    private EmailQueueRepositoryInterface $queue_repository;
    /**
     * Immediate send service.
     *
     * @var EmailService
     */
    private \AmeliaStay\Infrastructure\Email\EmailService $email_service;
    /**
     * Structured logger.
     *
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /**
     * Email types this queue sends.
     *
     * @var list<string>
     */
    private array $email_types;
    /**
     * Constructor.
     *
     * @param EmailQueueRepositoryInterface $queue_repository Queue persistence.
     * @param EmailService                  $email_service    Immediate send service.
     * @param LoggerInterface               $logger           Structured logger.
     * @param array                         $email_types      Email types this queue sends.
     * @phpstan-param list<string> $email_types
     */
    public function __construct(EmailQueueRepositoryInterface $queue_repository, \AmeliaStay\Infrastructure\Email\EmailService $email_service, LoggerInterface $logger, array $email_types)
    {
        $this->queue_repository = $queue_repository;
        $this->email_service = $email_service;
        $this->logger = $logger;
        $this->email_types = $email_types;
    }
    /**
     * Process one batch of due queue rows.
     */
    public function run(): void
    {
        /**
         * Fires before the email queue reads the rows that are due.
         *
         * @since 1.3.1
         */
        \do_action(self::BEFORE_RUN_HOOK);
        $limit = PluginSettings::get_queue_batch_size();
        $rows = $this->queue_repository->find_due_pending($limit, \gmdate('Y-m-d H:i:s'), $this->email_types);
        if (array() === $rows) {
            return;
        }
        $sent = 0;
        $failed = 0;
        foreach ($rows as $row) {
            $outcome = $this->dispatch_row($row);
            if ('sent' === $outcome) {
                ++$sent;
            } elseif ('failed' === $outcome) {
                ++$failed;
            }
        }
        $this->log_batch_summary($sent, $failed, $limit);
    }
    /**
     * Decode and send one queue row.
     *
     * @param array<string, mixed> $row Queue row.
     * @return string One of skipped|sent|failed.
     */
    private function dispatch_row(array $row): string
    {
        $parsed = $this->parse_queue_row($row);
        if (null === $parsed) {
            return 'skipped';
        }
        $merge_fields = $this->decode_merge_fields_or_fail($parsed['id'], $parsed['merge_raw']);
        if (null === $merge_fields) {
            return 'failed';
        }
        return $this->send_and_finalize($parsed['id'], $parsed['template_key'], $parsed['recipient'], $merge_fields, $parsed['property_id']);
    }
    /**
     * Normalize a queue row into scalars, or null when the row is unusable.
     *
     * @param array<string, mixed> $row Queue row.
     * @return array{id:int, property_id:int, template_key:string, recipient:string, merge_raw:string}|null
     */
    private function parse_queue_row(array $row): ?array
    {
        $id = isset($row['id']) ? (int) $row['id'] : 0;
        $property_id = isset($row['property_id']) ? (int) $row['property_id'] : 0;
        $template_key = isset($row['template_key']) ? (string) $row['template_key'] : '';
        $recipient = isset($row['recipient']) ? (string) $row['recipient'] : '';
        $merge_raw = isset($row['merge_fields']) ? (string) $row['merge_fields'] : '{}';
        if (1 > $id || '' === $template_key || '' === $recipient) {
            return null;
        }
        return array('id' => $id, 'property_id' => $property_id, 'template_key' => $template_key, 'recipient' => $recipient, 'merge_raw' => $merge_raw);
    }
    /**
     * Decode merge_fields JSON or record a queue failure.
     *
     * @param int    $queue_id  Queue row id for failure logging.
     * @param string $merge_raw JSON payload from the queue row.
     * @return array<string, mixed>|null Decoded map, or null when invalid (failure recorded).
     */
    private function decode_merge_fields_or_fail(int $queue_id, string $merge_raw): ?array
    {
        try {
            $merge_fields = \json_decode($merge_raw, \true, 512, \JSON_THROW_ON_ERROR);
            if (!\is_array($merge_fields)) {
                $this->queue_repository->record_send_failure($queue_id, 'merge_fields JSON must decode to an object.');
                return null;
            }
            return $merge_fields;
        } catch (Throwable $e) {
            $this->queue_repository->record_send_failure($queue_id, 'Invalid merge_fields JSON: ' . $e->getMessage());
            return null;
        }
    }
    /**
     * Send one queued message and update queue status.
     *
     * @param int                  $queue_id     Queue row id.
     * @param string               $template_key Template key.
     * @param string               $recipient    Recipient address.
     * @param array<string, mixed> $merge_fields Decoded merge map.
     * @param int                  $property_id  Property scope.
     * @return string One of sent|failed.
     */
    private function send_and_finalize(int $queue_id, string $template_key, string $recipient, array $merge_fields, int $property_id): string
    {
        try {
            $ok = $this->email_service->send($template_key, $recipient, $merge_fields, $property_id);
            if ($ok) {
                $this->queue_repository->mark_sent($queue_id);
                return 'sent';
            }
            $this->queue_repository->record_send_failure($queue_id, 'wp_mail returned false.');
            return 'failed';
        } catch (Throwable $e) {
            $this->queue_repository->record_send_failure($queue_id, $e->getMessage());
            return 'failed';
        }
    }
    /**
     * Log a batch processing summary line.
     *
     * @param int $sent   Successfully sent count.
     * @param int $failed Failed send count.
     * @param int $limit  Batch size used.
     */
    private function log_batch_summary(int $sent, int $failed, int $limit): void
    {
        $this->logger->info('Amelia Stay email queue processed.', array('sent' => $sent, 'failed' => $failed, 'batch' => $limit));
    }
}
