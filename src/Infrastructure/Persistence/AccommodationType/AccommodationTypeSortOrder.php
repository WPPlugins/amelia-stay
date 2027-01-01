<?php

/**
 * Property-scoped accommodation type order allocation.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/** Allocates positions while the caller owns a transaction. */
final class AccommodationTypeSortOrder
{
    /**
     * Append a new type with the legacy unassigned position (zero).
     *
     * @param object            $wpdb Database connection.
     * @param AccommodationType $type New type.
     */
    public static function assign(object $wpdb, AccommodationType $type): void
    {
        self::lock_property($wpdb, $type->property_id());
        if (0 === $type->to_array()['sort_order']) {
            $type->apply_update(array('sort_order' => self::next($wpdb, $type->property_id())));
        }
    }
    /**
     * Serialize allocations, including the first type of a property.
     *
     * @param object $wpdb Database connection.
     * @param int    $property_id Property id.
     * @throws AccommodationTypeException When the property cannot be locked.
     */
    public static function lock_property(object $wpdb, int $property_id): void
    {
        $result = $wpdb->query($wpdb->prepare('SELECT id FROM %i WHERE id = %d AND status != %s FOR UPDATE', $wpdb->prefix . 'amst_properties', $property_id, LifecycleStatus::Deleted()->value));
        if (1 !== $result) {
            throw new AccommodationTypeException(\esc_html__('Could not lock the property for accommodation type ordering.', 'amelia-stay'), 'ameliastay_accommodation_type_persistence_failed', 500);
        }
    }
    /**
     * Read the current maximum after acquiring the property lock.
     *
     * @param object $wpdb Database connection.
     * @param int    $property_id Property id.
     * @return int Next one-based position.
     * @throws AccommodationTypeException When the order cannot be read.
     */
    public static function next(object $wpdb, int $property_id): int
    {
        $maximum = $wpdb->get_var($wpdb->prepare('SELECT sort_order FROM %i WHERE property_id = %d AND deleted_at IS NULL AND status != %s ORDER BY sort_order DESC LIMIT 1 FOR UPDATE', $wpdb->prefix . 'amst_accommodation_types', $property_id, LifecycleStatus::Deleted()->value));
        if ('' !== $wpdb->last_error) {
            throw new AccommodationTypeException(\esc_html__('Could not read the accommodation type order.', 'amelia-stay'), 'ameliastay_accommodation_type_persistence_failed', 500);
        }
        return (int) $maximum + 1;
    }
}
