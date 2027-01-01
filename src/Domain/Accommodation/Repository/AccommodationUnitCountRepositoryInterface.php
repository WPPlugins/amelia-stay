<?php

/**
 * Accommodation unit count persistence contract.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Accommodation\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Provides grouped accommodation unit counts for admin list enrichment.
 */
interface AccommodationUnitCountRepositoryInterface
{
    /**
     * Count accommodations for multiple accommodation types scoped to one property.
     *
     * @param EntityId    $property_id            Property id.
     * @param int[]       $accommodation_type_ids Accommodation type ids.
     * @param string|null $status                 active|inactive or null for any non-deleted.
     *
     * @return array<int, int> Map of accommodation_type_id => count.
     */
    public function count_by_accommodation_type_ids(EntityId $property_id, array $accommodation_type_ids, ?string $status = null): array;
}
