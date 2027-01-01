<?php

/**
 * Amenity category repository contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Amenity\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Entity\AmenityCategory;
/**
 * Read-only predefined category persistence contract.
 */
interface AmenityCategoryRepositoryInterface
{
    /**
     * Ordered predefined categories.
     *
     * @return AmenityCategory[]
     */
    public function find_all(): array;
    /**
     * Find by id.
     *
     * @param int $id Category id.
     */
    public function find_by_id(int $id): ?AmenityCategory;
}
