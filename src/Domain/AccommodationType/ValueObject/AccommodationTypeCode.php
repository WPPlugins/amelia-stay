<?php

/**
 * Short admin code of an accommodation type.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Optional code of 1-5 uppercase letters or numbers.
 */
final class AccommodationTypeCode implements ValueObject
{
    /**
     * Normalized code.
     *
     * @var string|null
     */
    private ?string $code;
    /**
     * Constructor.
     *
     * @param mixed $code Optional code.
     */
    public function __construct($code = null)
    {
        $this->code = self::normalize($code);
    }
    /**
     * Code, or null when not set.
     */
    public function value(): ?string
    {
        return $this->code;
    }
    /**
     * Normalize the raw code.
     *
     * @param mixed $value Raw code value.
     *
     * @return string|null
     *
     * @throws AccommodationTypeException When value is invalid.
     */
    private static function normalize($value): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_scalar($value)) {
            throw new AccommodationTypeException('Accommodation type code must be a string.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'code'));
        }
        $code = \strtoupper(\trim((string) $value));
        if ('' === $code) {
            return null;
        }
        if (\strlen($code) > 5 || !\preg_match('/^[A-Z0-9]+$/', $code)) {
            throw new AccommodationTypeException('Accommodation type code must be 1-5 uppercase letters or numbers.', 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'code'));
        }
        return $code;
    }
    /**
     * {@inheritDoc}
     *
     * @param object $other Other value object.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->code === $other->code;
    }
}
