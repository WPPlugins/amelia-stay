<?php

/**
 * Optional star rating value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Nullable 1–5 stars.
 */
final class StarRating implements ValueObject
{
    /**
     * Rating or null when unrated.
     *
     * @var int|null
     */
    private ?int $value;
    /**
     * Constructor.
     *
     * @param mixed $value Null or integer-like value 1–5.
     *
     * @throws PropertyException When value is outside 1-5.
     */
    public function __construct($value)
    {
        if (null === $value || '' === $value) {
            $this->value = null;
            return;
        }
        if (\is_string($value)) {
            $value = \trim($value);
            if ('' === $value || !\preg_match('/^\d+$/', $value)) {
                throw new PropertyException('Star rating must be an integer between 1 and 5.', 'ameliastay_property_invalid_field', 422, array('field' => 'star_rating'));
            }
            $value = (int) $value;
        }
        if (!\is_int($value) || $value < 1 || $value > 5) {
            throw new PropertyException('Star rating must be between 1 and 5.', 'ameliastay_property_invalid_field', 422, array('field' => 'star_rating'));
        }
        $this->value = $value;
    }
    /**
     * Nullable rating.
     */
    public function value(): ?int
    {
        return $this->value;
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other object.
     *
     * @return bool
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }
}
