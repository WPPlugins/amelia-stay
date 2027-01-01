<?php

/**
 * Lightweight accommodation type existence query.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Checks active ownership without hydrating an accommodation type aggregate.
 */
final class WpdbAccommodationTypeExistenceQuery
{
    /**
     * @var object
     * @readonly
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb Database adapter.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Check whether an active accommodation type belongs to an active property.
     *
     * @param EntityId $property_id Property id.
     * @param EntityId $id          Accommodation type id.
     */
    public function exists(EntityId $property_id, EntityId $id): bool
    {
        return $this->find_active($property_id, $id, \false);
    }
    /**
     * Lock an active accommodation type and its active property for update.
     *
     * @param EntityId $property_id Property id.
     * @param EntityId $id          Accommodation type id.
     */
    public function lock_active(EntityId $property_id, EntityId $id): bool
    {
        return $this->find_active($property_id, $id, \true);
    }
    /**
     * Find an active accommodation type with an optional row lock.
     *
     * @param EntityId $property_id Property id.
     * @param EntityId $id          Accommodation type id.
     * @param bool     $for_update  Whether to lock matching rows.
     */
    private function find_active(EntityId $property_id, EntityId $id, bool $for_update): bool
    {
        $wpdb = $this->wpdb;
        $table = $wpdb->prefix . 'amst_accommodation_types';
        $props = $wpdb->prefix . 'amst_properties';
        if ($for_update) {
            $found = $wpdb->get_var($wpdb->prepare('SELECT rt.id FROM %i rt INNER JOIN %i p ON p.id = rt.property_id WHERE rt.property_id = %d AND rt.id = %d AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s FOR UPDATE', $table, $props, $property_id->to_int(), $id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value));
        } else {
            $found = $wpdb->get_var($wpdb->prepare('SELECT rt.id FROM %i rt INNER JOIN %i p ON p.id = rt.property_id WHERE rt.property_id = %d AND rt.id = %d AND rt.deleted_at IS NULL AND rt.status != %s AND p.status != %s', $table, $props, $property_id->to_int(), $id->to_int(), LifecycleStatus::Deleted()->value, LifecycleStatus::Deleted()->value));
        }
        return null !== $found && '' !== $found;
    }
}
