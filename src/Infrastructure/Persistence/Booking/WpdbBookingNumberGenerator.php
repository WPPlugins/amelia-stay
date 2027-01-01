<?php

/**
 * Atomic booking number generation via $wpdb.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Service\BookingNumberGenerator;
use DateTimeImmutable;
/**
 * Generates AS-YYYYMMDD-NNN references. Must be called inside an active
 * transaction so the COUNT + INSERT pair is serialized.
 */
final class WpdbBookingNumberGenerator implements BookingNumberGenerator
{
    /**
     * WordPress DB abstraction (global `$wpdb` or test stub).
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Table name prefix (includes `amst_`).
     *
     * @var string
     */
    private string $prefix;
    /**
     * Constructor — captures the global $wpdb reference.
     */
    public function __construct()
    {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->prefix = $wpdb->prefix . 'amst_';
    }
    /**
     * Generate a unique booking number within the current transaction.
     *
     * Uses COUNT(*) with FOR UPDATE to serialize concurrent inserts.
     *
     * Format: `AS-{property_id}-YYYYMMDD-NNN`. Including the property_id
     * token keeps the number globally unique (the `uq_booking_number`
     * index spans all properties) while the daily sequence stays
     * per-property.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $date        Arrival date used in the reference.
     *
     * @return string Format AS-{property_id}-YYYYMMDD-NNN.
     */
    public function generate(int $property_id, DateTimeImmutable $date): string
    {
        $wpdb = $this->wpdb;
        $table = $this->prefix . 'bookings';
        $date_str = $date->format('Ymd');
        $like_prefix = \sprintf('AS-%d-%s-%%', $property_id, $date_str);
        $count = (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE property_id = %d AND booking_number LIKE %s FOR UPDATE', $table, $property_id, $like_prefix));
        return self::format($property_id, $date, $count + 1);
    }
    /**
     * Booking number for a property, arrival date and daily sequence.
     *
     * @param int               $property_id Property scope.
     * @param DateTimeImmutable $date        Arrival date used in the reference.
     * @param int               $sequence    Daily sequence, starting at 1.
     */
    public static function format(int $property_id, DateTimeImmutable $date, int $sequence): string
    {
        return \sprintf('AS-%d-%s-%03d', $property_id, $date->format('Ymd'), $sequence);
    }
}
