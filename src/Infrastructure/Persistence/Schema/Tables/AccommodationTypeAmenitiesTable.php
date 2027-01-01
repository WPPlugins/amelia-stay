<?php

/**
 * Canonical schema for accommodation_type_amenities (baseline 1).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Schema\Tables;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Persistence\Schema\AbstractSchemaTable;
/** Final table definition; no historical conversions. */
final class AccommodationTypeAmenitiesTable extends AbstractSchemaTable
{
    /** Table name without the WordPress/plugin prefix. */
    public const NAME = 'accommodation_type_amenities';
    /** Required columns, in storage order. */
    protected const COLUMNS = array('property_id', 'accommodation_type_id', 'amenity_id', 'is_featured', 'sort_order');
    /** Required index names. */
    protected const INDEXES = array('PRIMARY', 'accommodation_order', 'amenity_id');
    /** Required foreign key count. */
    protected const FOREIGN_KEYS = 2;
    /** Create only a missing table; failures propagate before version stamping. */
    public function create(): void
    {
        $wpdb = $this->wpdb;
        $this->assert_created($wpdb->query($wpdb->prepare("CREATE TABLE %i (\n\t\t\t\t`property_id` bigint unsigned NOT NULL,\n\t\t\t\t`accommodation_type_id` bigint unsigned NOT NULL,\n\t\t\t\t`amenity_id` bigint unsigned NOT NULL,\n\t\t\t\t`is_featured` tinyint unsigned NOT NULL DEFAULT '0',\n\t\t\t\t`sort_order` int unsigned NOT NULL DEFAULT '0',\n\t\t\t\tPRIMARY KEY (`property_id`,`accommodation_type_id`,`amenity_id`),\n\t\t\t\tKEY `accommodation_order` (`property_id`,`accommodation_type_id`,`sort_order`),\n\t\t\t\tKEY `amenity_id` (`amenity_id`),\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`amenity_id`) REFERENCES %i (`id`) ON DELETE RESTRICT,\n\t\t\t\tCONSTRAINT %i FOREIGN KEY (`property_id`, `accommodation_type_id`) REFERENCES %i (`property_id`, `id`) ON DELETE CASCADE\n\t\t\t\t) ENGINE=InnoDB DEFAULT CHARACTER SET %i COLLATE %i", $this->table('accommodation_type_amenities'), $this->foreign_key_name('accommodation_type_amenities_amenity'), $this->table('amenities'), $this->foreign_key_name('accommodation_type_amenities_type'), $this->table('accommodation_types'), $this->charset, $this->collation)));
    }
}
