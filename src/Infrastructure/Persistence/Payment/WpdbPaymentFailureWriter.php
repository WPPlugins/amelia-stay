<?php

/**
 * Conditional failure write on amst_payments.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Repository\PaymentFailureWriterInterface;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
/**
 * One UPDATE keyed by id and the pending status: a row a capture already settled matches
 * nothing and is left as it is.
 */
final class WpdbPaymentFailureWriter implements PaymentFailureWriterInterface
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress $wpdb instance.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * {@inheritDoc}
     *
     * @param int $payment_id Payment primary key.
     *
     * @throws RuntimeException When the update fails.
     */
    public function fail_if_pending(int $payment_id): bool
    {
        $now = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
        $result = $this->wpdb->update($this->wpdb->prefix . 'amst_payments', array('status' => PaymentStatus::Failed()->value, 'updated_at' => $now), array('id' => $payment_id, 'status' => PaymentStatus::Pending()->value), array('%s', '%s'), array('%d', '%s'));
        if (\false === $result) {
            throw new RuntimeException('Failed to mark payment failed: ' . \esc_html((string) $this->wpdb->last_error));
        }
        return 1 === $result;
    }
}
