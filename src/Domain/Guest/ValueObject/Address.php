<?php

/**
 * Guest street address (PII lines only).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Guest\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Wraps encrypted address lines; city/postal/country live on {@see Guest}.
 */
final class Address implements ValueObject
{
    /**
     * First address line when set.
     *
     * @var string|null
     */
    private ?string $line1;
    /**
     * Second address line when set.
     *
     * @var string|null
     */
    private ?string $line2;
    /**
     * Constructor.
     *
     * @param string|null $line1 Line 1.
     * @param string|null $line2 Line 2.
     */
    public function __construct(?string $line1, ?string $line2)
    {
        $this->line1 = null !== $line1 ? \trim($line1) : null;
        $this->line2 = null !== $line2 ? \trim($line2) : null;
        if ('' === $this->line1) {
            $this->line1 = null;
        }
        if ('' === $this->line2) {
            $this->line2 = null;
        }
    }
    /**
     * First line.
     *
     * @return string|null
     */
    public function get_line1(): ?string
    {
        return $this->line1;
    }
    /**
     * Second line.
     *
     * @return string|null
     */
    public function get_line2(): ?string
    {
        return $this->line2;
    }
    /**
     * Structural equality.
     *
     * @param object $other Other.
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this->line1 === $other->line1 && $this->line2 === $other->line2;
    }
}
