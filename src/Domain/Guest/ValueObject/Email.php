<?php

/**
 * Guest email value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
use InvalidArgumentException;
/**
 * Normalized guest email.
 */
final class Email implements ValueObject
{
    /**
     * Normalized address.
     *
     * @var string
     */
    private string $value;
    /**
     * Constructor.
     *
     * @param string $value Email string.
     *
     * @throws InvalidArgumentException When not a valid email.
     */
    public function __construct(string $value)
    {
        $value = \trim(\strtolower($value));
        if ('' !== $value && \false === \filter_var($value, \FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email address.');
        }
        $this->value = $value;
    }
    /**
     * Email string.
     */
    public function get_value(): string
    {
        return $this->value;
    }
    /**
     * Structural equality.
     *
     * @param object $other Other.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->value === $other->value;
    }
}
