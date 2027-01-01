<?php

/**
 * Cancellation penalty type on rules.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Backed by `amst_cancellation_rules.penalty_type` ENUM.
 */
final class PenaltyType extends \AmeliaStay\Support\BackedEnum implements ValueObject
{
    public static function None()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('None', 'none');
        }
        return $instance;
    }
    public static function Percentage()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Percentage', 'percentage');
        }
        return $instance;
    }
    public static function Nights()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Nights', 'nights');
        }
        return $instance;
    }
    public static function Full()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Full', 'full');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::None(), self::Percentage(), self::Nights(), self::Full()];
    }
    /**
     * Parse a stored penalty type string.
     *
     * @param string $value Raw penalty type string.
     *
     * @throws FinanceException When invalid.
     */
    public static function from_string(string $value): self
    {
        $v = self::tryFrom(\trim($value));
        if (null === $v) {
            throw new FinanceException('Invalid penalty type.', 'ameliastay_finance_invalid_penalty_type', 422, array('field' => 'penalty_type'));
        }
        return $v;
    }
    /**
     * All allowed penalty type strings.
     *
     * @return list<string>
     */
    public static function allowed_strings(): array
    {
        return array_map(static fn(self $c): string => $c->value, self::cases());
    }
    /**
     * String value for persistence/API.
     *
     * @return string
     */
    public function value(): string
    {
        return $this->value;
    }
    /**
     * Structural equality comparison.
     *
     * @param object $other Other value.
     *
     * @return bool
     */
    public function equals(object $other): bool
    {
        return $other instanceof self && $this === $other;
    }
}
