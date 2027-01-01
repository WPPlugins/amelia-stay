<?php

/**
 * Slug existence queries for accommodation types.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Isolates slug lookup SQL for lower repository complexity.
 */
final class WpdbAccommodationTypeSlugLookup
{
    /**
     * Whether a slug exists for the property (non-deleted rows).
     *
     * @param object        $wpdb        WordPress database object.
     * @param string        $table       Accommodation types table name.
     * @param EntityId      $property_id Property id.
     * @param string        $slug        Slug.
     * @param EntityId|null $exclude_id Optional id to ignore.
     *
     * @return bool
     */
    public static function slug_exists(object $wpdb, string $table, EntityId $property_id, string $slug, ?EntityId $exclude_id = null): bool
    {
        $found = null;
        if (null !== $exclude_id) {
            $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND slug = %s AND deleted_at IS NULL AND status != %s AND id != %d LIMIT 1', $table, $property_id->to_int(), $slug, LifecycleStatus::Deleted()->value, $exclude_id->to_int()));
        } else {
            $found = $wpdb->get_var($wpdb->prepare('SELECT id FROM %i WHERE property_id = %d AND slug = %s AND deleted_at IS NULL AND status != %s LIMIT 1', $table, $property_id->to_int(), $slug, LifecycleStatus::Deleted()->value));
        }
        return null !== $found && '' !== $found;
    }
}
