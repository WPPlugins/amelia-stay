<?php

/**
 * IANA timezone value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
use DateTimeZone;
/**
 * Validates against PHP timezone identifiers.
 */
final class Timezone implements \AmeliaStay\Domain\Shared\ValueObject\ValueObject
{
    /**
     * Identifier string.
     *
     * @var string
     */
    private string $value;
    /**
     * Constructor.
     *
     * @param string $value IANA identifier (e.g. Europe/Belgrade).
     *
     * @throws DomainException When timezone is invalid.
     */
    public function __construct(string $value)
    {
        $value = \trim($value);
        if ('' === $value) {
            throw new DomainException('Timezone is required.', 'ameliastay_domain_invalid_field', 422, array('field' => 'timezone'));
        }
        try {
            new DateTimeZone($value);
        } catch (\Exception $e) {
            unset($e);
            throw new DomainException('Invalid timezone identifier.', 'ameliastay_domain_invalid_field', 422, array('field' => 'timezone'));
        }
        $this->value = $value;
    }
    /**
     * Identifier.
     */
    public function value(): string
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
