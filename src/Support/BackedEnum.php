<?php

/**
 * PHP 7.4-compatible base class for downgraded backed enums.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Abstract base that Rector's DowngradeBackedEnumRector generates subclasses of.
 *
 * In the PHP 8.1 source this file exists solely so the class is present in
 * `build/` after transpilation. The 8.1 source itself continues to use native
 * PHP backed enums; this class is never referenced from 8.1 source.
 *
 * After Rector downgrades this file, `readonly` is stripped, union types are
 * removed, and `catch (\ValueError)` gains a variable — leaving pure PHP 7.4.
 */
abstract class BackedEnum
{
    /**
     * The enum case name (e.g. 'Pending').
     *
     * @var string
     * @readonly
     */
    public string $name;
    /**
     * The backed value (e.g. 'pending').
     *
     * @var string|int
     * @readonly
     */
    public $value;
    /**
     * Subclasses are instantiated only by their own static factory methods.
     *
     * @param string     $name  Enum case name.
     * @param string|int $value Backed value.
     */
    protected function __construct(string $name, $value)
    {
        $this->name = $name;
        $this->value = $value;
    }
    /**
     * Return all case instances for this enum class.
     *
     * Each generated subclass overrides this to return its own singletons.
     *
     * @return list<static>
     */
    abstract public static function cases(): array;
    /**
     * Return the case whose backed value equals $value, or throw.
     *
     * @param string|int $value Backed value to look up.
     *
     * @return static
     * @throws \ValueError When no case matches.
     */
    public static function from($value)
    {
        foreach (static::cases() as $case) {
            if ($case->value === $value) {
                return $case;
            }
        }
        throw new \ValueError(\esc_html((string) $value) . ' is not a valid value for ' . static::class);
    }
    /**
     * Return the case whose backed value equals $value, or null.
     *
     * @param string|int $value Backed value to look up.
     *
     * @return static|null
     */
    public static function tryFrom($value): ?self
    {
        try {
            return static::from($value);
        } catch (\ValueError $exception) {
            return null;
        }
    }
}
