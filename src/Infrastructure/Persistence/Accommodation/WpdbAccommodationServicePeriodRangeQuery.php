<?php

/**
 * Sparse service-period reads without loading rows from demand gaps.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Entity\AccommodationServicePeriod;
use RuntimeException;
/** Reads each overlapping period once, in stable event order. */
final class WpdbAccommodationServicePeriodRangeQuery
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress database connection.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
    }
    /**
     * Read periods intersecting at least one half-open demand range.
     *
     * @param int                                         $property_id Property scope.
     * @param array<int, array{from: string, to: string}> $ranges Half-open date ranges.
     *
     * @return AccommodationServicePeriod[]
     * @throws RuntimeException When the range query cannot be prepared.
     */
    public function run(int $property_id, array $ranges): array
    {
        if (array() === $ranges) {
            return array();
        }
        $parameters = array($this->wpdb->prefix . 'amst_accommodation_service_periods', $property_id);
        foreach ($ranges as $range) {
            $parameters[] = $range['to'];
            $parameters[] = $range['from'];
        }
        $query = 'SELECT * FROM %i WHERE property_id = %d AND deleted_at IS NULL AND (' . \implode(' OR ', \array_fill(0, \count($ranges), '(start_date < %s AND (end_date IS NULL OR end_date > %s))')) . ') ORDER BY start_date ASC, id ASC';
        $wpdb = $this->wpdb;
        $prepared = \call_user_func_array(array($wpdb, 'prepare'), \array_merge(array($query), $parameters));
        if (!\is_string($prepared)) {
            throw new RuntimeException('Could not prepare accommodation service-period range query.');
        }
        $rows = \call_user_func(array($wpdb, 'get_results'), $prepared, \ARRAY_A);
        return \array_map(static fn(array $row): AccommodationServicePeriod => AccommodationServicePeriod::from_persistence($row), \is_array($rows) ? $rows : array());
    }
}
