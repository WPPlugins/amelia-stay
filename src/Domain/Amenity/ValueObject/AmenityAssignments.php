<?php

/**
 * Ordered amenity assignments.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Amenity\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AmenityException;
/**
 * Validates unique positive amenity IDs, featured values, and normalized ordering.
 */
final class AmenityAssignments
{
    /** Maximum number of featured amenities. */
    private const MAX_FEATURED = 10;
    /**
     * Normalized assignment rows.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $items;
    /**
     * Constructor.
     *
     * @param array<int, int|array<string, mixed>> $items Assignment inputs.
     * @throws AmenityException When ids are invalid or duplicated.
     */
    public function __construct(array $items = array())
    {
        $normalized = array();
        $seen = array();
        $featured = 0;
        foreach (array_values($items) as $position => $item) {
            $amenity_id = is_array($item) ? (int) ($item['amenity_id'] ?? 0) : (int) $item;
            if ($amenity_id < 1) {
                throw new AmenityException('Amenity id must be positive.', 'ameliastay_amenity_invalid_field', 422, array('field' => 'amenity_ids'));
            }
            if (isset($seen[$amenity_id])) {
                throw new AmenityException('Amenity ids must be unique.', 'ameliastay_amenity_duplicate_assignment', 422, array('field' => 'amenity_ids'));
            }
            $seen[$amenity_id] = \true;
            $is_featured = is_array($item) && !empty($item['is_featured']);
            $featured += $is_featured ? 1 : 0;
            $normalized[] = array('amenity_id' => $amenity_id, 'is_featured' => $is_featured, 'sort_order' => $position, 'slug' => is_array($item) && isset($item['slug']) ? (string) $item['slug'] : null);
        }
        self::assert_featured_limit($featured);
        $this->items = $normalized;
    }
    /**
     * Enforce the featured amenity limit.
     *
     * @param int $featured Featured assignment count.
     * @throws AmenityException When the limit is exceeded.
     */
    private static function assert_featured_limit(int $featured): void
    {
        if ($featured <= self::MAX_FEATURED) {
            return;
        }
        throw new AmenityException('No more than 10 amenities can be featured.', 'ameliastay_amenity_featured_limit_exceeded', 422, array('field' => 'amenity_assignments'));
    }
    /**
     * Normalized assignment rows.
     *
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->items;
    }
    /**
     * Ordered amenity ids.
     *
     * @return int[]
     */
    public function ids(): array
    {
        return array_column($this->items, 'amenity_id');
    }
    /**
     * Ordered slugs available on loaded assignments.
     *
     * @return string[]
     */
    public function slugs(): array
    {
        return array_values(array_filter(array_column($this->items, 'slug'), static fn($slug): bool => is_string($slug) && '' !== $slug));
    }
}
