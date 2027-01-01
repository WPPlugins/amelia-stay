<?php

/**
 * External calendar events for room and unassigned lanes.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Calendar;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Entity\AvailabilityBlock;
use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use AmeliaStay\Infrastructure\Persistence\Availability\StoredBlockReader;
/**
 * Projects stored blocks (room or type scope) for the calendar. A block carries its identity,
 * source, scope, dates, notes and the version a delete is checked against.
 */
final class CalendarICalBlockEventQuery
{
    /**
     * Reads the stored blocks.
     *
     * @var ExternalBlockReaderInterface
     */
    private ExternalBlockReaderInterface $reader;
    /**
     * Constructor.
     *
     * @param object                            $wpdb WordPress database connection.
     * @param ExternalBlockReaderInterface|null $reader Block reader; the stored reader when omitted.
     */
    public function __construct(object $wpdb, ?ExternalBlockReaderInterface $reader = null)
    {
        $this->reader = $reader ?? new StoredBlockReader($wpdb);
    }
    /**
     * Return pooled and fixed blocks overlapping a half-open range.
     *
     * @param int    $property_id Property scope.
     * @param string $from Inclusive first date.
     * @param string $to_exclusive Exclusive last date.
     * @return array<int,array<string,mixed>>
     */
    public function run(int $property_id, string $from, string $to_exclusive): array
    {
        $rows = $this->reader->timeline_rows($property_id, $from, $to_exclusive);
        return array_map(fn(array $row): array => $this->event($property_id, $row), $rows);
    }
    /**
     * Map a block to the discriminated public event contract.
     *
     * @param int                 $property_id Property scope.
     * @param array<string,mixed> $row Query row.
     * @return array<string,mixed>
     */
    private function event(int $property_id, array $row): array
    {
        return array('kind' => 'ical_block', 'id' => (int) $row['id'], 'source' => 'manual' === ($row['source'] ?? '') ? 'manual' : 'ical', 'accommodation_type_id' => (int) $row['accommodation_type_id'], 'accommodation_id' => isset($row['accommodation_id']) ? (int) $row['accommodation_id'] : null, 'start_date' => (string) $row['external_check_in'], 'end_date' => (string) $row['external_check_out'], 'notes' => isset($row['notes']) && '' !== (string) $row['notes'] ? (string) $row['notes'] : null, 'version' => AvailabilityBlock::from_row(array('property_id' => $property_id) + $row)->version());
    }
}
