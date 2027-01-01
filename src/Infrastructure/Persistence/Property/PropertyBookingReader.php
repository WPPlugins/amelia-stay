<?php

/**
 * Read-only booking metadata for single-property responses.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Property;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PropertyException;
/**
 * Checks for any non-deleted booking without loading booking records.
 */
final class PropertyBookingReader
{
    /**
     * WordPress database abstraction or test double.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Initialize the reader.
     *
     * @param object $wpdb Database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Include all booking statuses, excluding soft-deleted rows.
     *
     * @param int $property_id Property scope.
     * @return bool
     * @throws PropertyException When the query fails.
     */
    public function has_bookings(int $property_id): bool
    {
        $wpdb = $this->wpdb;
        $id = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND deleted_at IS NULL LIMIT 1', $wpdb->prefix . 'amst_bookings', $property_id));
        if ('' !== $wpdb->last_error) {
            throw new PropertyException('Could not read property booking metadata.', 'ameliastay_property_read_failed', 500);
        }
        return null !== $id;
    }
}
