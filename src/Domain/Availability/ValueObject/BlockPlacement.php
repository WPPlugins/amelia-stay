<?php

/**
 * Where and when a block closes inventory.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
use DateTimeImmutable;
/**
 * The accommodation type, the room (null: one unit of the type, pooled) and the closed nights
 * `[check_in, check_out)` of a block.
 */
final class BlockPlacement
{
    /**
     * @var int
     * @readonly
     */
    public int $accommodation_type_id;
    /**
     * @var int|null
     * @readonly
     */
    public ?int $accommodation_id;
    /**
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $check_in;
    /**
     * @var DateTimeImmutable
     * @readonly
     */
    public DateTimeImmutable $check_out;
    /** Longest block, in nights, that staff can save. */
    public const MAX_NIGHTS = 3660;
    /**
     * Constructor.
     *
     * @param int               $accommodation_type_id Accommodation type.
     * @param int|null          $accommodation_id Room, or null for a type block.
     * @param DateTimeImmutable $check_in First closed night.
     * @param DateTimeImmutable $check_out Exclusive end.
     */
    private function __construct(int $accommodation_type_id, ?int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out)
    {
        $this->accommodation_type_id = $accommodation_type_id;
        $this->accommodation_id = $accommodation_id;
        $this->check_in = $check_in;
        $this->check_out = $check_out;
    }
    /**
     * A validated placement.
     *
     * @param int               $accommodation_type_id Accommodation type.
     * @param int|null          $accommodation_id Room, or null for a type block.
     * @param DateTimeImmutable $check_in First closed night.
     * @param DateTimeImmutable $check_out Exclusive end.
     * @throws AccommodationException When the type, the room or the dates are invalid.
     */
    public static function of(int $accommodation_type_id, ?int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out): self
    {
        $check_in = $check_in->setTime(0, 0);
        $check_out = $check_out->setTime(0, 0);
        if ($check_out <= $check_in) {
            throw new AccommodationException('The end date must be after the start date.', 'ameliastay_block_invalid_dates', 422, array('field' => 'end_date'));
        }
        if ((int) $check_in->diff($check_out)->days > self::MAX_NIGHTS) {
            throw new AccommodationException('A block can be at most ten years long.', 'ameliastay_block_invalid_dates', 422, array('field' => 'end_date'));
        }
        if ($accommodation_type_id < 1) {
            throw new AccommodationException('Choose an accommodation type.', 'ameliastay_block_invalid_field', 422, array('field' => 'accommodation_type_id'));
        }
        if (null !== $accommodation_id && $accommodation_id < 1) {
            throw new AccommodationException('Choose an active accommodation of this type.', 'ameliastay_block_invalid_field', 422, array('field' => 'accommodation_id'));
        }
        return new self($accommodation_type_id, $accommodation_id, $check_in, $check_out);
    }
    /**
     * A stored placement, trusted as saved.
     *
     * @param int               $accommodation_type_id Accommodation type.
     * @param int|null          $accommodation_id Room, or null for a type block.
     * @param DateTimeImmutable $check_in First closed night.
     * @param DateTimeImmutable $check_out Exclusive end.
     */
    public static function stored(int $accommodation_type_id, ?int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out): self
    {
        return new self($accommodation_type_id, null !== $accommodation_id && $accommodation_id > 0 ? $accommodation_id : null, $check_in, $check_out);
    }
}
