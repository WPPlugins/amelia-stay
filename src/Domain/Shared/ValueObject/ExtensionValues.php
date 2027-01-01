<?php

/**
 * Values that optional code keeps on an entity or a request.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Shared\ValueObject;

defined( 'ABSPATH' ) || exit;

/**
 * Carries values between loading and saving an entity for the code that owns them. The owner picks
 * the name, puts the value here when the entity is loaded and stores it when the entity is saved.
 * The entity itself neither reads, applies, exposes nor saves a value. A checkout request carries the
 * values its owner read from the guest's request in the same way.
 */
final class ExtensionValues
{
    /**
     * Values by name.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $values = array();
    /**
     * A value, or null when none was set.
     *
     * @param string $name Name the owner picked.
     * @return array<string, mixed>|null
     */
    public function get(string $name): ?array
    {
        return $this->values[$name] ?? null;
    }
    /**
     * Set or remove a value.
     *
     * @param string                    $name  Name the owner picked.
     * @param array<string, mixed>|null $value Validated value, null for none.
     */
    public function set(string $name, ?array $value): void
    {
        if (null === $value) {
            unset($this->values[$name]);
            return;
        }
        $this->values[$name] = $value;
    }
}
