<?php

/**
 * Outbound email queue persistence.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Email\Port;

defined( 'ABSPATH' ) || exit;

/**
 * Repository for `amst_email_queue`.
 */
interface EmailQueueRepositoryInterface
{
    /**
     * Pending rows of the given templates due for send (UTC comparison on scheduled_at).
     *
     * @param int      $limit                Maximum rows to return.
     * @param string   $scheduled_before_utc Upper bound for scheduled_at (UTC `Y-m-d H:i:s`).
     * @param string[] $template_keys        Template keys to return.
     * @return list<array<string, mixed>>
     */
    public function find_due_pending(int $limit, string $scheduled_before_utc, array $template_keys): array;
    /**
     * Mark a queue item as successfully sent.
     *
     * @param int $id Queue row identifier.
     */
    public function mark_sent(int $id): void;
    /**
     * Increment attempts and set failed after threshold.
     *
     * @param int    $id             Queue row identifier.
     * @param string $error_message  Failure reason for operators.
     */
    public function record_send_failure(int $id, string $error_message): void;
    /**
     * Insert a pending queue row.
     *
     * @param int|null             $booking_id        Optional booking reference.
     * @param int                  $property_id      Property scope.
     * @param string               $template_key     Template identifier.
     * @param string               $recipient        Recipient mailbox.
     * @param array<string, mixed> $merge_fields     Mustache merge data.
     * @param string               $scheduled_at_utc When to send (UTC `Y-m-d H:i:s`).
     */
    public function enqueue(?int $booking_id, int $property_id, string $template_key, string $recipient, array $merge_fields, string $scheduled_at_utc): void;
    /**
     * Delete all pending queue rows for a booking (e.g. on cancellation or date change).
     *
     * @param int $booking_id Booking primary key.
     */
    public function delete_pending_for_booking(int $booking_id): void;
}
