<?php

/**
 * WordPress `$wpdb` implementation for the email queue.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Email;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Email\Port\EmailQueueRepositoryInterface;
/**
 * CRUD helpers for `amst_email_queue`.
 */
final class WpdbEmailQueueRepository implements EmailQueueRepositoryInterface
{
    /**
     * WordPress database object (or test double).
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Fully qualified queue table name.
     *
     * @var string
     */
    private string $table;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database object or test double.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->table = $wpdb->prefix . 'amst_email_queue';
    }
    /**
     * Fetches due pending queue rows of the given templates.
     *
     * {@inheritDoc}
     *
     * @param int      $limit                Maximum rows to return.
     * @param string   $scheduled_before_utc Upper bound for scheduled_at (UTC `Y-m-d H:i:s`).
     * @param string[] $template_keys        Template keys to return.
     */
    public function find_due_pending(int $limit, string $scheduled_before_utc, array $template_keys): array
    {
        $keys = \array_values($template_keys);
        if (1 > $limit || array() === $keys) {
            return array();
        }
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT id, booking_id, property_id, template_key, recipient, merge_fields
				FROM %i
				WHERE status = %s AND scheduled_at <= %s AND template_key IN (' . \implode(', ', \array_fill(0, \count($keys), '%s')) . ')
				ORDER BY scheduled_at ASC
				LIMIT %d', \array_merge(array($this->table, 'pending', $scheduled_before_utc), $keys, array($limit))), \ARRAY_A);
        return \is_array($rows) ? \array_values(\array_filter($rows, 'is_array')) : array();
    }
    /**
     * Marks a queue row as sent.
     *
     * {@inheritDoc}
     *
     * @param int $id Queue row identifier.
     */
    public function mark_sent(int $id): void
    {
        $wpdb = $this->wpdb;
        $now = \gmdate('Y-m-d H:i:s');
        $this->assert_ok($wpdb->query($wpdb->prepare('UPDATE %i SET status = %s, sent_at = %s WHERE id = %d AND status = %s', $this->table, 'sent', $now, $id, 'pending')), 'mark_sent');
    }
    /**
     * Records a failed send attempt for a queue row.
     *
     * {@inheritDoc}
     *
     * @param int    $id             Queue row identifier.
     * @param string $error_message  Failure reason for operators.
     */
    public function record_send_failure(int $id, string $error_message): void
    {
        $wpdb = $this->wpdb;
        $this->assert_ok($wpdb->query($wpdb->prepare('UPDATE %i SET
						attempts = attempts + 1,
						error_message = %s,
						status = IF(attempts + 1 >= 3, %s, %s)
					WHERE id = %d AND status = %s', $this->table, $error_message, 'failed', 'pending', $id, 'pending')), 'record_send_failure');
    }
    /**
     * {@inheritDoc}
     *
     * @param int|null             $booking_id         Optional booking reference.
     * @param int                  $property_id      Property scope.
     * @param string               $template_key     Template identifier.
     * @param string               $recipient        Recipient mailbox.
     * @param array<string, mixed> $merge_fields     Mustache merge data.
     * @param string               $scheduled_at_utc When to send (UTC `Y-m-d H:i:s`).
     *
     * @throws \RuntimeException When insert fails.
     */
    public function enqueue(?int $booking_id, int $property_id, string $template_key, string $recipient, array $merge_fields, string $scheduled_at_utc): void
    {
        $json = \wp_json_encode($merge_fields, \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
        $data = array();
        $formats = array();
        if (null !== $booking_id) {
            $data['booking_id'] = $booking_id;
            $formats[] = '%d';
        }
        $data['property_id'] = $property_id;
        $data['template_key'] = $template_key;
        $data['recipient'] = $recipient;
        $data['merge_fields'] = $json;
        $data['scheduled_at'] = $scheduled_at_utc;
        $data['status'] = 'pending';
        $data['attempts'] = 0;
        $data['error_message'] = null;
        $data['created_at'] = \gmdate('Y-m-d H:i:s');
        $formats[] = '%d';
        $formats[] = '%s';
        $formats[] = '%s';
        $formats[] = '%s';
        $formats[] = '%s';
        $formats[] = '%s';
        $formats[] = '%d';
        $formats[] = '%s';
        $formats[] = '%s';
        $result = $this->wpdb->insert($this->table, $data, $formats);
        if (\false === $result) {
            throw new \RuntimeException(\esc_html('Email queue insert failed: ' . (string) $this->wpdb->last_error));
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param int $booking_id Booking primary key.
     */
    public function delete_pending_for_booking(int $booking_id): void
    {
        $wpdb = $this->wpdb;
        $this->assert_ok($wpdb->query($wpdb->prepare('DELETE FROM %i WHERE booking_id = %d AND status = %s', $this->table, $booking_id, 'pending')), 'delete_pending_for_booking');
    }
    /**
     * Fail fast when a queue SQL statement does not succeed.
     *
     * @param int|false $result  wpdb::query() return value.
     * @param string    $context Short label for error messages.
     *
     * @throws \RuntimeException When the statement fails.
     */
    private function assert_ok($result, string $context): void
    {
        if (\false === $result || '' !== (string) $this->wpdb->last_error) {
            throw new \RuntimeException(\esc_html(\sprintf('Email queue %s failed: %s', $context, (string) $this->wpdb->last_error)));
        }
    }
}
