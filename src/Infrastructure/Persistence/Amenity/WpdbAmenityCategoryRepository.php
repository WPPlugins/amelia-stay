<?php

/**
 * Wpdb amenity category repository.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Amenity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Entity\AmenityCategory;
use AmeliaStay\Domain\Amenity\Repository\AmenityCategoryRepositoryInterface;
/**
 * Reads predefined portfolio-wide amenity categories.
 */
final class WpdbAmenityCategoryRepository implements AmenityCategoryRepositoryInterface
{
    /**
     * @var object
     * @readonly
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database adapter.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * {@inheritDoc}
     */
    public function find_all(): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE is_system = 1 ORDER BY sort_order ASC, id ASC', $this->table()), \ARRAY_A);
        if (!is_array($rows)) {
            return array();
        }
        return array_map(static fn(array $row): AmenityCategory => AmenityCategory::from_row($row), $rows);
    }
    /**
     * Find by id.
     *
     * @param int $id Category id.
     */
    public function find_by_id(int $id): ?AmenityCategory
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d AND is_system = 1', $this->table(), $id), \ARRAY_A);
        return is_array($row) ? AmenityCategory::from_row($row) : null;
    }
    /**
     * Category table name.
     */
    private function table(): string
    {
        return $this->wpdb->prefix . 'amst_amenity_categories';
    }
}
