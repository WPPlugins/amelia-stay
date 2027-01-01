<?php

/**
 * Batch payment reader.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\ReadModel\BookingPaymentSummary;
use AmeliaStay\Infrastructure\Persistence\Payment\PaymentSummaryStatus;
use RuntimeException;
/**
 * Bounded payment aggregation for the booking list.
 */
final class BookingListPayments
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Read payment totals for a bounded booking batch.
     *
     * @param int   $property_id Property scope.
     * @param int[] $booking_ids Booking IDs.
     * @return array<int,BookingPaymentSummary>
     * @throws RuntimeException On a failed query.
     */
    public function summarize_for_bookings(int $property_id, array $booking_ids): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT booking_id, SUM(CASE WHEN kind = 'payment' AND status <> 'voided' THEN 1 ELSE 0 END) AS payment_count,\n\t\t\t\tCOALESCE(SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN amount_cents ELSE 0 END),0) AS paid_amount_cents,\n\t\t\t\tCOALESCE(SUM(CASE WHEN kind = 'refund' AND status = 'succeeded' THEN amount_cents ELSE 0 END),0) AS refunded_amount_cents,\n\t\t\t\tCOALESCE(SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN retained_amount_cents ELSE 0 END),0) AS retained_amount_cents,\n\t\t\t\tSUM(CASE WHEN kind = 'payment' AND status = 'pending' THEN 1 ELSE 0 END) AS pending_count,\n\t\t\t\tSUM(CASE WHEN kind = 'payment' AND status = 'pending' AND method NOT IN ('cash','external_terminal','bank_transfer') THEN 1 ELSE 0 END) AS online_pending_count,\n\t\t\t\tSUM(CASE WHEN kind = 'payment' AND status = 'failed' THEN 1 ELSE 0 END) AS failed_count\n\t\t\t\tFROM %i WHERE property_id = %d AND INSTR(CONCAT(',', %s, ','), CONCAT(',', booking_id, ',')) AND deleted_at IS NULL GROUP BY booking_id", $wpdb->prefix . 'amst_payments', $property_id, implode(',', $booking_ids)), \ARRAY_A);
        if ('' !== (string) $wpdb->last_error) {
            throw new RuntimeException(esc_html__('Booking payments could not be loaded.', 'amelia-stay'));
        }
        $result = array();
        foreach ($rows ?? array() as $row) {
            $result[(int) $row['booking_id']] = new BookingPaymentSummary((int) $row['booking_id'], (int) $row['paid_amount_cents'], (int) $row['refunded_amount_cents'], (int) $row['retained_amount_cents'], PaymentSummaryStatus::from_row($row), (int) $row['payment_count'], (int) ($row['online_pending_count'] ?? 0));
        }
        return $result;
    }
}
