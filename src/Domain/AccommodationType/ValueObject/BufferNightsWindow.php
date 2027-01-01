<?php

/**
 * Directional buffer nights around existing bookings.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Non-negative prep/turnover buffers with max 30 nights each.
 */
final class BufferNightsWindow implements ValueObject
{
    /**
     * Maximum allowed buffer nights per side.
     */
    public const MAX_BUFFER = 30;
    /**
     * Nights blocked before existing booking arrival.
     *
     * @var int
     */
    private int $before;
    /**
     * Nights blocked after existing booking departure.
     *
     * @var int
     */
    private int $after;
    /**
     * Constructor.
     *
     * @param int $before Prep nights before arrival.
     * @param int $after  Turnover nights after departure.
     *
     * @throws AccommodationTypeException When out of range.
     */
    public function __construct(int $before, int $after)
    {
        $this->assert_value($before, 'buffer_nights_before');
        $this->assert_value($after, 'buffer_nights_after');
        $this->before = $before;
        $this->after = $after;
    }
    /**
     * Prep nights before arrival.
     */
    public function before(): int
    {
        return $this->before;
    }
    /**
     * Turnover nights after departure.
     */
    public function after(): int
    {
        return $this->after;
    }
    /**
     * Persistable array.
     *
     * @return array{buffer_nights_before: int, buffer_nights_after: int}
     */
    public function to_array(): array
    {
        return array('buffer_nights_before' => $this->before, 'buffer_nights_after' => $this->after);
    }
    /**
     * {@inheritDoc}
     *
     * @param object $other Other value object.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->before === $other->before && $this->after === $other->after;
    }
    /**
     * Assert one buffer value.
     *
     * @param int    $value Value.
     * @param string $field Field name.
     *
     * @return void
     *
     * @throws AccommodationTypeException When out of range.
     */
    private function assert_value(int $value, string $field): void
    {
        if ($value < 0) {
            throw new AccommodationTypeException('Buffer nights cannot be negative.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => \esc_html($field)));
        }
        if ($value > self::MAX_BUFFER) {
            throw new AccommodationTypeException('Buffer nights cannot exceed 30.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => \esc_html($field)));
        }
    }
}
