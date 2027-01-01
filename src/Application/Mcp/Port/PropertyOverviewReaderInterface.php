<?php

/**
 * Outbound read-model port for property daily operational overview.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Mcp\Port;

defined( 'ABSPATH' ) || exit;

/**
 * Supplies daily front-desk and conflict counters for one property.
 */
interface PropertyOverviewReaderInterface
{
    /**
     * Read daily booking and conflict counts for a property on its local business date.
     *
     * @param int    $property_id Property primary key.
     * @param string $timezone    Property IANA timezone.
     * @param string $today       Property-local `Y-m-d` date.
     *
     * @return array{
     *   arriving_today: int,
     *   departing_today: int,
     *   in_house: int,
     *   needs_action: int,
     *   unassigned_upcoming: int,
     *   conflict_dates_count: int
     * }
     */
    public function read_counts(int $property_id, string $timezone, string $today): array;
}
