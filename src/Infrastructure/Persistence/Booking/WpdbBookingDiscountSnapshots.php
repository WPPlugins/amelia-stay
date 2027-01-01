<?php

/**
 * Removal of the discounts a booking recorded, shared by the aggregate repository.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

/**
 * Coupon and length-of-stay discount of a booking, separate from ordinary aggregate saves. Core
 * applies no discounts, so it only takes them off a booking whose stay is priced again; the
 * modules write the ones they apply.
 */
trait WpdbBookingDiscountSnapshots
{
    /**
     * {@inheritDoc}
     *
     * Redemptions are counted from `coupon_id`, so the booking no longer uses up the coupon.
     *
     * @param int $booking_id  Booking id.
     * @param int $property_id Property scope.
     *
     * @throws \RuntimeException On database failure or missing booking.
     */
    public function clear_coupon_application(int $booking_id, int $property_id): void
    {
        $updated = $this->wpdb->update($this->bookings_table, array('coupon_id' => null, 'coupon_code' => null, 'coupon_discount_cents' => 0, 'coupon_snapshot' => null, 'updated_at' => gmdate('Y-m-d H:i:s')), array('id' => $booking_id, 'property_id' => $property_id, 'deleted_at' => null), array('%d', '%s', '%d', '%s', '%s'), array('%d', '%d', '%s'));
        if (\false === $updated) {
            throw new \RuntimeException('Could not clear the coupon of the scoped booking.');
        }
        if (0 === $updated) {
            $this->assert_scoped_booking_exists($booking_id, $property_id, 'Could not find the scoped booking to clear the coupon of.');
        }
    }
    /**
     * {@inheritDoc}
     *
     * @param int $booking_id  Booking id.
     * @param int $property_id Property scope.
     * @throws \RuntimeException On database failure or missing booking.
     */
    public function clear_los_discount(int $booking_id, int $property_id): void
    {
        $updated = $this->wpdb->update($this->bookings_table, array('los_discount_cents' => 0, 'los_discount_snapshot' => null, 'updated_at' => gmdate('Y-m-d H:i:s')), array('id' => $booking_id, 'property_id' => $property_id, 'deleted_at' => null), array('%d', '%s', '%s'), array('%d', '%d', '%s'));
        if (\false === $updated) {
            throw new \RuntimeException('Could not clear the length-of-stay discount of the scoped booking.');
        }
        if (0 === $updated) {
            $this->assert_scoped_booking_exists($booking_id, $property_id, 'Could not find the scoped booking to clear the length-of-stay discount of.');
        }
    }
    /**
     * An identical same-second write is successful only for an existing scoped row.
     *
     * @param int    $booking_id Booking id.
     * @param int    $property_id Owning property.
     * @param string $message Failure message.
     * @throws \RuntimeException When the live booking does not exist in this scope.
     */
    private function assert_scoped_booking_exists(int $booking_id, int $property_id, string $message): void
    {
        $wpdb = $this->wpdb;
        $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE id = %d AND property_id = %d AND deleted_at IS NULL', $this->bookings_table, $booking_id, $property_id));
        if (null === $found || '' !== $wpdb->last_error) {
            throw new \RuntimeException(\esc_html($message));
        }
    }
}
