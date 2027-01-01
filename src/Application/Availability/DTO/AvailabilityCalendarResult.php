<?php

/**
 * Result of a public availability calendar request.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Availability\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityCalendar;
/**
 * The calendar days with the scope and range they were computed for.
 */
final class AvailabilityCalendarResult
{
    /**
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $accommodation_type_id;
    /**
     * @var string
     * @readonly
     */
    public string $from;
    /**
     * @var string
     * @readonly
     */
    public string $to;
    /**
     * @var string
     * @readonly
     */
    public string $today;
    /**
     * @var AvailabilityCalendar
     * @readonly
     */
    public AvailabilityCalendar $calendar;
    /**
     * @var int[]|null
     * @readonly
     */
    public ?array $accommodation_type_ids = null;
    /**
     * Constructor.
     *
     * @param int                  $property_id           Property id.
     * @param int|null             $accommodation_type_id Accommodation type filter, or null for the whole property.
     * @param string               $from                  First day (Y-m-d).
     * @param string               $to                    Last day (Y-m-d).
     * @param string               $today                 Property-local today (Y-m-d).
     * @param AvailabilityCalendar $calendar              One entry per day of the range.
     * @param int[]|null           $accommodation_type_ids Explicit list filter, or null when omitted.
     */
    public function __construct(int $property_id, ?int $accommodation_type_id, string $from, string $to, string $today, AvailabilityCalendar $calendar, ?array $accommodation_type_ids = null)
    {
        $this->property_id = $property_id;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->from = $from;
        $this->to = $to;
        $this->today = $today;
        $this->calendar = $calendar;
        $this->accommodation_type_ids = $accommodation_type_ids;
    }
    /**
     * Public response payload: no prices, no unit counts.
     *
     * @return array{
     *   property_id: int,
     *   accommodation_type_id: int|null,
     *   accommodation_type_ids?: int[],
     *   from: string,
     *   to: string,
     *   today: string,
     *   dates: array<string, array{open_for_arrival: bool, closed_to_departure: bool, held: bool}>
     * }
     */
    public function to_array(): array
    {
        $dates = array();
        foreach ($this->calendar->days() as $day) {
            $dates[$day->date] = array('open_for_arrival' => $day->open_for_arrival, 'closed_to_departure' => $day->closed_to_departure, 'held' => $day->held);
        }
        $result = array('property_id' => $this->property_id, 'accommodation_type_id' => $this->accommodation_type_id, 'from' => $this->from, 'to' => $this->to, 'today' => $this->today, 'dates' => $dates);
        if (null !== $this->accommodation_type_ids) {
            $result['accommodation_type_ids'] = $this->accommodation_type_ids;
        }
        return $result;
    }
}
