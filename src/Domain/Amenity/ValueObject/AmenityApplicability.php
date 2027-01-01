<?php

/**
 * Amenity applicability value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Amenity\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AmenityException;
/**
 * Defines where an amenity may be assigned.
 */
final class AmenityApplicability
{
    /**
     * @var string
     * @readonly
     */
    private string $value;
    public const PROPERTY = 'property';
    public const ACCOMMODATION_TYPE = 'accommodation_type';
    public const BOTH = 'both';
    private const VALUES = array(self::PROPERTY, self::ACCOMMODATION_TYPE, self::BOTH);
    /**
     * Constructor.
     *
     * @param string $value Applicability value.
     * @throws AmenityException When the value is unsupported.
     */
    public function __construct(string $value)
    {
        $this->value = $value;
        if (!in_array($value, self::VALUES, \true)) {
            throw new AmenityException('Invalid amenity applicability.', 'ameliastay_amenity_invalid_field', 422, array('field' => 'applicability'));
        }
    }
    /** Default applicability for custom amenities. */
    public static function accommodation_type(): self
    {
        return new self(self::ACCOMMODATION_TYPE);
    }
    /** Scalar value. */
    public function value(): string
    {
        return $this->value;
    }
    /**
     * Whether this amenity can be assigned to one target.
     *
     * @param string $target Assignment target.
     */
    public function allows(string $target): bool
    {
        return self::BOTH === $this->value || $target === $this->value;
    }
}
