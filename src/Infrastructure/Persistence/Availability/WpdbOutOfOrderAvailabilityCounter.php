<?php

/**
 * OOO accommodation counts by hotel night.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Availability;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
/**
 * Isolates service-period querying and date aggregation from the core availability repository.
 */
final class WpdbOutOfOrderAvailabilityCounter
{
    /**
     * Count distinct OOO rooms for each date.
     *
     * @param object                       $wpdb                     WordPress database connection.
     * @param WpdbAvailabilitySchemaHelper $schema                   Schema helper.
     * @param string                       $periods_table            Service-period table.
     * @param string                       $accommodations_table     Physical room table.
     * @param int                          $property_id              Property scope.
     * @param int                          $accommodation_type_id    Accommodation type.
     * @param DateTimeImmutable            $from                     First date, inclusive.
     * @param DateTimeImmutable            $to                       Last date, inclusive.
     * @param int|null                     $accommodation_id Optional physical room scope.
     *
     * @return array<string, int>
     */
    public static function count(object $wpdb, \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilitySchemaHelper $schema, string $periods_table, string $accommodations_table, int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, ?int $accommodation_id = null): array
    {
        $empty = \AmeliaStay\Infrastructure\Persistence\Availability\WpdbAvailabilityDateHelper::empty_date_map($from, $to);
        if ($property_id < 1 || $accommodation_type_id < 1 || !$schema->table_exists($periods_table)) {
            return $empty;
        }
        $rows = self::query_rows($wpdb, $periods_table, $accommodations_table, $property_id, $accommodation_type_id, $from, $to, $accommodation_id);
        return self::aggregate($empty, $rows);
    }
    /**
     * Query OOO rows intersecting the requested range.
     *
     * @param object            $wpdb                  WordPress database connection.
     * @param string            $periods_table         Service-period table.
     * @param string            $accommodations_table  Physical room table.
     * @param int               $property_id           Property scope.
     * @param int               $accommodation_type_id Accommodation type.
     * @param DateTimeImmutable $from                  First date, inclusive.
     * @param DateTimeImmutable $to                    Last date, inclusive.
     * @param int|null          $accommodation_id Optional physical room scope.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function query_rows(object $wpdb, string $periods_table, string $accommodations_table, int $property_id, int $accommodation_type_id, DateTimeImmutable $from, DateTimeImmutable $to, ?int $accommodation_id = null): array
    {
        $rows = $wpdb->get_results($wpdb->prepare('SELECT DISTINCT p.accommodation_id, p.start_date, p.end_date
				FROM %i p
				INNER JOIN %i a ON a.id = p.accommodation_id AND a.property_id = p.property_id
				WHERE p.property_id = %d AND a.accommodation_type_id = %d AND (%d = 0 OR p.accommodation_id = %d)
					AND a.status = %s
					AND p.service_status = %s
					AND p.deleted_at IS NULL
					AND p.start_date <= %s
					AND (p.end_date IS NULL OR p.end_date > %s)', $periods_table, $accommodations_table, $property_id, $accommodation_type_id, $accommodation_id ?? 0, $accommodation_id ?? 0, 'active', 'out_of_order', $to->format('Y-m-d'), $from->format('Y-m-d')), \ARRAY_A);
        return \is_array($rows) ? $rows : array();
    }
    /**
     * Fold service periods into distinct room counts.
     *
     * @param array<string, int>               $date_map Date map.
     * @param array<int, array<string, mixed>> $rows OOO rows.
     *
     * @return array<string, int>
     */
    private static function aggregate(array $date_map, array $rows): array
    {
        $rooms_by_date = \array_fill_keys(\array_keys($date_map), array());
        foreach ($rows as $row) {
            $start = (string) $row['start_date'];
            $end = isset($row['end_date']) ? (string) $row['end_date'] : null;
            $id = (int) $row['accommodation_id'];
            foreach (\array_keys($rooms_by_date) as $date) {
                if ($start <= $date && (null === $end || $end > $date)) {
                    $rooms_by_date[$date][$id] = \true;
                }
            }
        }
        return \array_map('count', $rooms_by_date);
    }
}
