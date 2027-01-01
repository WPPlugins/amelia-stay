<?php

/**
 * Calendar fixed-room conflict projection.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Calendar;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Calendar\ExternalBlockCapacityConflictDetector;
use DateTimeImmutable;
/** Uses the fixed-room inventory rules of the availability ledger. */
final class CalendarRoomConflictQuery
{
    /**
     * @var ExternalBlockCapacityConflictDetector
     */
    private ExternalBlockCapacityConflictDetector $conflict_detector;
    /**
     * Constructor.
     *
     * @param ExternalBlockCapacityConflictDetector $conflict_detector Shared inventory conflicts.
     */
    public function __construct(ExternalBlockCapacityConflictDetector $conflict_detector)
    {
        $this->conflict_detector = $conflict_detector;
    }
    /**
     * Derive distinct nightly room conflicts from the same inventory ledger as exports.
     *
     * @param int                            $property_id Property scope.
     * @param array<int,array<string,mixed>> $block_events External events in the range.
     * @param DateTimeImmutable              $from First night.
     * @param DateTimeImmutable              $to Exclusive last date.
     * @return array<string,array<string,mixed>>
     */
    public function run(int $property_id, array $block_events, DateTimeImmutable $from, DateTimeImmutable $to): array
    {
        $rooms = array();
        foreach ($block_events as $event) {
            if (null !== $event['accommodation_id']) {
                $rooms[$event['accommodation_id']] = $event['accommodation_type_id'];
            }
        }
        $result = array();
        foreach ($rooms as $room_id => $type_id) {
            foreach ($this->conflict_detector->room_over_occupancy($property_id, (int) $type_id, (int) $room_id, $from, $to) as $night) {
                $result[$night['date'] . '-' . $room_id] = array('date' => $night['date'], 'accommodation_id' => (int) $room_id, 'excess_units' => $night['excess_units']);
            }
        }
        return $result;
    }
}
