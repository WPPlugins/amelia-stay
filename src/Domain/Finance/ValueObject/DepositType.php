<?php

/**
 * Deposit collection type on cancellation policies.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Shared\ValueObject\ValueObject;
/**
 * Backed by `amst_cancellation_policies.deposit_type` ENUM.
 */
final class DepositType extends \AmeliaStay\Support\BackedEnum implements ValueObject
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
    public static function FirstNight()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('FirstNight', 'first_night');
        }
        return $instance;
    }
    public static function FullPrepayment()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('FullPrepayment', 'full_prepayment');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::None(), self::Percentage(), self::FirstNight(), self::FullPrepayment()];
    }
    /**
     * Parse a stored deposit type string.
     *
     * @param string $value Raw deposit type string.
     *
     * @throws FinanceException When invalid.
     */
    public static function from_string(string $value): self
    {
        $v = self::tryFrom(\trim($value));
        if (null === $v) {
            throw new FinanceException('Invalid deposit type.', 'ameliastay_finance_invalid_deposit_type', 422, array('field' => 'deposit_type'));
        }
        return $v;
    }
    /**
     * Allowed strings for validation layers that expect string lists.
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
