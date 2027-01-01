<?php

/**
 * Shared entity identifier value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
/**
 * Positive integer identifier wrapper for persisted entities.
 */
final class EntityId implements \AmeliaStay\Domain\Shared\ValueObject\ValueObject
{
    /**
     * Identifier value.
     *
     * @var int
     */
    private int $value;
    /**
     * Constructor.
     *
     * @param int $value Database id, must be > 0.
     *
     * @throws DomainException When id is invalid.
     */
    public function __construct(int $value)
    {
        if ($value < 1) {
            throw new DomainException('Entity id must be a positive integer.', 'ameliastay_domain_invalid_field', 422, array('field' => 'id'));
        }
        $this->value = $value;
    }
    /**
     * Integer value.
     */
    public function to_int(): int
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
