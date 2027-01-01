<?php

/**
 * Shared contract for immutable domain value objects.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Value objects are equal by encapsulated value, not identity.
 */
interface ValueObject
{
    /**
     * Compare structural equality with another value object.
     *
     * @param object $other Any object instance.
     *
     * @return bool
     */
    public function equals(object $other): bool;
}
