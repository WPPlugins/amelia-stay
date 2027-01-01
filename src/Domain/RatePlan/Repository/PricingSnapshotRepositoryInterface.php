<?php

/**
 * Consistent pricing source data.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\DateRange;
/**
 * Batched property-scoped source reads shared by calendar and editors.
 */
interface PricingSnapshotRepositoryInterface
{
    /**
     * Read property settings, plans, accommodation types and date-scoped rows.
     *
     * @param int            $property_id Property scope.
     * @param DateRange|null $range Inclusive range; null includes all persisted dates.
     * @param bool           $for_update Lock current rows inside a mutation; false reads a consistent snapshot.
     * @return array<string, mixed>
     */
    public function read(int $property_id, ?DateRange $range, bool $for_update = \false): array;
}
