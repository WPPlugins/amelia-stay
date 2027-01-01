<?php

/**
 * Whether a configured charge rule is a tax or fee.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
/**
 * Charge accounting kind.
 */
final class ChargeKind extends \AmeliaStay\Support\BackedEnum
{
    public static function Tax()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Tax', 'tax');
        }
        return $instance;
    }
    public static function Fee()
    {
        static $instance = null;
        if ($instance === null) {
            $instance = new self('Fee', 'fee');
        }
        return $instance;
    }
    public static function cases(): array
    {
        return [self::Tax(), self::Fee()];
    }
    /**
     * Parse a DB or API string into a kind.
     *
     * @param string $value Raw kind string.
     *
     * @throws FinanceException When the value is not a known kind.
     */
    public static function from_string(string $value): self
    {
        $v = self::tryFrom(\trim($value));
        if (null === $v) {
            throw new FinanceException('Invalid charge kind.', 'ameliastay_finance_charge_invalid_type', 422, array('kind' => \esc_html($value)));
        }
        return $v;
    }
    /**
     * Raw value for persistence / API.
     */
    public function value(): string
    {
        return $this->value;
    }
}
