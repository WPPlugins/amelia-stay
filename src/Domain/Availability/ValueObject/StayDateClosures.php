<?php

/**
 * Per-day arrival and departure closures by accommodation type.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Which (accommodation type, day) pairs can start or end a stay under the restriction rules.
 *
 * Only open pairs are stored, so an unknown type or day reads as closed.
 */
final class StayDateClosures
{
    /**
     * @var array<int, array<string, true>>
     */
    private array $arrival_open;
    /**
     * @var array<int, array<string, true>>
     */
    private array $departure_open;
    /**
     * @var array<int, array<string, int>>
     */
    private array $arrival_nights = array();
    /**
     * Constructor.
     *
     * @param array<int, array<string, true>> $arrival_open   Days a stay can start, keyed by type id and Y-m-d.
     * @param array<int, array<string, true>> $departure_open Days a stay can end, keyed by type id and Y-m-d.
     * @param array<int, array<string, int>>  $arrival_nights Fewest nights a stay starting on an open day lasts
     *                                                        under its plans' minimum stay; 1 when absent.
     */
    public function __construct(array $arrival_open, array $departure_open, array $arrival_nights = array())
    {
        $this->arrival_open = $arrival_open;
        $this->departure_open = $departure_open;
        $this->arrival_nights = $arrival_nights;
    }
    /**
     * Closures with no open day at all.
     */
    public static function all_closed(): self
    {
        return new self(array(), array());
    }
    /**
     * Whether no stay of this type can start on the day.
     *
     * @param int    $accommodation_type_id Accommodation type id.
     * @param string $date                  Day (Y-m-d).
     */
    public function arrival_closed(int $accommodation_type_id, string $date): bool
    {
        return !isset($this->arrival_open[$accommodation_type_id][$date]);
    }
    /**
     * Whether no stay of this type can end on the day.
     *
     * @param int    $accommodation_type_id Accommodation type id.
     * @param string $date                  Day (Y-m-d).
     */
    public function departure_closed(int $accommodation_type_id, string $date): bool
    {
        return !isset($this->departure_open[$accommodation_type_id][$date]);
    }
    /**
     * Fewest nights a stay of this type starting on the day must last: the shortest minimum stay
     * among the plans that let it start there, at least 1.
     *
     * @param int    $accommodation_type_id Accommodation type id.
     * @param string $date                  Day (Y-m-d).
     */
    public function arrival_nights(int $accommodation_type_id, string $date): int
    {
        return \max(1, $this->arrival_nights[$accommodation_type_id][$date] ?? 1);
    }
    /**
     * The longest of those stays, so inventory can be read for every night they cover.
     */
    public function longest_arrival_nights(): int
    {
        $longest = 1;
        foreach ($this->arrival_nights as $days) {
            foreach ($days as $nights) {
                $longest = \max($longest, $nights);
            }
        }
        return $longest;
    }
}
