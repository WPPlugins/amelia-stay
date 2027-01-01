<?php

/**
 * SELECT … FOR UPDATE on active physical accommodations (availability transactions).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

/**
 * Isolated from {@see WpdbAvailabilityRepository} to keep that class under PHPMD complexity limits.
 */
final class WpdbAvailabilityLockRunner
{
    /**
     * Lock active, sellable accommodation rows for a property + accommodation type.
     *
     * @param object $wpdb          wpdb or test double.
     * @param string $accommodations_table Full `amst_accommodations` table name.
     * @param int    $property_id  Property id.
     * @param int    $accommodation_type_id Accommodation type id.
     *
     * @throws \RuntimeException When the locking query fails.
     */
    public static function lock_active_accommodations_for_update(object $wpdb, string $accommodations_table, int $property_id, int $accommodation_type_id): void
    {
        $result = $wpdb->query($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND accommodation_type_id = %d AND status = %s FOR UPDATE', $accommodations_table, $property_id, $accommodation_type_id, 'active'));
        if (\false === $result) {
            if (\function_exists('do_action')) {
                \do_action('ameliastay_lock_accommodations_for_update_failed', $wpdb);
            }
            throw new \RuntimeException(\esc_html(\sprintf('lock_accommodations_for_update failed: %s', (string) $wpdb->last_error)));
        }
    }
}
