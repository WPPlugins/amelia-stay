<?php

/**
 * Amenity repository contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Amenity\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Entity\Amenity;
/**
 * Portfolio-wide amenity persistence contract.
 */
interface AmenityRepositoryInterface
{
    /**
     * Find by id.
     *
     * @param int $id Amenity id.
     */
    public function find_by_id(int $id): ?Amenity;
    /**
     * Find by slug.
     *
     * @param string $slug Stable slug.
     */
    public function find_by_slug(string $slug): ?Amenity;
    /**
     * Find by stable slugs, keyed by slug.
     *
     * @param string[] $slugs Amenity slugs.
     * @return array<string, Amenity>
     */
    public function find_by_slugs(array $slugs): array;
    /**
     * Find the portfolio-wide catalog.
     */
    public function find_catalog(): \AmeliaStay\Domain\Amenity\Repository\AmenityCollection;
    /**
     * Save an amenity.
     *
     * @param Amenity $amenity Amenity entity.
     */
    public function save(Amenity $amenity): void;
    /**
     * Delete an amenity.
     *
     * @param Amenity $amenity Amenity entity.
     */
    public function delete(Amenity $amenity): void;
    /**
     * Check conflicts.
     *
     * @param string   $name       Display name.
     * @param string   $slug       Stable slug.
     * @param int|null $exclude_id Optional excluded id.
     */
    public function exists_by_name_or_slug(string $name, string $slug, ?int $exclude_id = null): bool;
    /**
     * Count usage.
     *
     * @param int      $amenity_id Amenity id.
     * @param int|null $property_id Optional property id.
     */
    public function usage_count(int $amenity_id, ?int $property_id = null): int;
    /**
     * Count property-scoped assignments for multiple amenities.
     *
     * @param int[] $amenity_ids Amenity ids.
     * @param int   $property_id Property id.
     * @return array<int, int>
     */
    public function usage_counts(array $amenity_ids, int $property_id): array;
}
