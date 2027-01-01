<?php

/**
 * Normalizes charge rule rate fields from DB rows and update payloads.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\Finance\ValueObject\ChargeType;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Keeps rate parsing out of the entity.
 */
final class ChargeRulePayloadHelper
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Resolve rate fields when hydrating from a row or create payload.
     *
     * @param ChargeType           $charge_type Resolved type.
     * @param array<string, mixed> $data        Source data.
     *
     * @return array{rate_percent:?string,amount_cents:?int,adult_amount_cents:?int,child_amount_cents:?int}
     */
    public static function rates_from_row_payload(ChargeType $charge_type, array $data): array
    {
        if (ChargeType::PercentageOfAccommodation() === $charge_type) {
            return array('rate_percent' => self::normalize_rate_percent_string((string) ($data['rate_percent'] ?? '')), 'amount_cents' => null, 'adult_amount_cents' => null, 'child_amount_cents' => null);
        }
        if (\in_array($charge_type, array(ChargeType::FlatPerPerson(), ChargeType::FlatPerPersonPerNight()), \true)) {
            return array('rate_percent' => null, 'amount_cents' => null, 'adult_amount_cents' => self::parse_amount_cents_field($data['adult_amount_cents'] ?? $data['amount_cents'] ?? 0), 'child_amount_cents' => self::parse_amount_cents_field($data['child_amount_cents'] ?? 0));
        }
        return array('rate_percent' => null, 'amount_cents' => self::parse_amount_cents_field($data['amount_cents'] ?? null), 'adult_amount_cents' => null, 'child_amount_cents' => null);
    }
    /**
     * Resolve rate fields for rule updates.
     *
     * @param ChargeRule           $current   Current rule.
     * @param ChargeType           $next_type Target type after update.
     * @param array<string, mixed> $data      Update payload.
     *
     * @return array{rate_percent:?string,amount_cents:?int,adult_amount_cents:?int,child_amount_cents:?int}
     *
     * @throws FinanceException When required rates are missing or invalid.
     */
    public static function rates_for_update(ChargeRule $current, ChargeType $next_type, array $data): array
    {
        $current_data = $current->to_api_array();
        $switched = $next_type->value() !== (string) $current_data['charge_type'];
        if (ChargeType::PercentageOfAccommodation() === $next_type) {
            return self::percentage_rates_for_update($current_data, $data, $switched);
        }
        if (\in_array($next_type, array(ChargeType::FlatPerPerson(), ChargeType::FlatPerPersonPerNight()), \true)) {
            return self::per_person_rates_for_update($current_data, $data, $switched);
        }
        return self::flat_rates_for_update($current_data, $data, $switched);
    }
    /**
     * Resolve percentage update rates.
     *
     * @param array<string, mixed> $current_data Current API data.
     * @param array<string, mixed> $data         Update payload.
     * @param bool                 $switched     Whether type changed.
     *
     * @return array{rate_percent:?string,amount_cents:?int,adult_amount_cents:?int,child_amount_cents:?int}
     *
     * @throws FinanceException When rate is missing.
     */
    private static function percentage_rates_for_update(array $current_data, array $data, bool $switched): array
    {
        if (\array_key_exists('rate_percent', $data)) {
            $rate = self::normalize_rate_percent_string((string) $data['rate_percent']);
        } elseif (!$switched) {
            $rate = (string) $current_data['rate_percent'];
        } else {
            throw self::missing_rate_exception('rate_percent');
        }
        return array('rate_percent' => $rate, 'amount_cents' => null, 'adult_amount_cents' => null, 'child_amount_cents' => null);
    }
    /**
     * Resolve per-person update rates.
     *
     * @param array<string, mixed> $current_data Current API data.
     * @param array<string, mixed> $data         Update payload.
     * @param bool                 $switched     Whether type changed.
     *
     * @return array{rate_percent:?string,amount_cents:?int,adult_amount_cents:?int,child_amount_cents:?int}
     *
     * @throws FinanceException When amount is invalid.
     */
    private static function per_person_rates_for_update(array $current_data, array $data, bool $switched): array
    {
        $adult = \array_key_exists('adult_amount_cents', $data) ? self::parse_amount_cents_field($data['adult_amount_cents']) : (!$switched ? (int) $current_data['adult_amount_cents'] : 0);
        $child = \array_key_exists('child_amount_cents', $data) ? self::parse_amount_cents_field($data['child_amount_cents']) : (!$switched ? (int) $current_data['child_amount_cents'] : 0);
        return array('rate_percent' => null, 'amount_cents' => null, 'adult_amount_cents' => $adult, 'child_amount_cents' => $child);
    }
    /**
     * Resolve flat update rates.
     *
     * @param array<string, mixed> $current_data Current API data.
     * @param array<string, mixed> $data         Update payload.
     * @param bool                 $switched     Whether type changed.
     *
     * @return array{rate_percent:?string,amount_cents:?int,adult_amount_cents:?int,child_amount_cents:?int}
     *
     * @throws FinanceException When amount is missing or invalid.
     */
    private static function flat_rates_for_update(array $current_data, array $data, bool $switched): array
    {
        if (\array_key_exists('amount_cents', $data)) {
            $amount = self::parse_amount_cents_field($data['amount_cents']);
        } elseif (!$switched) {
            $amount = (int) $current_data['amount_cents'];
        } else {
            throw self::missing_rate_exception('amount_cents');
        }
        return array('rate_percent' => null, 'amount_cents' => $amount, 'adult_amount_cents' => null, 'child_amount_cents' => null);
    }
    /**
     * Normalize percentage value to a fixed-precision decimal string.
     *
     * @param string $rate Raw rate.
     *
     * @throws FinanceException When rate is not numeric.
     */
    public static function normalize_rate_percent_string(string $rate): string
    {
        $rate = \trim($rate);
        if ('' === $rate) {
            return '0';
        }
        if (!\is_numeric($rate)) {
            throw new FinanceException('rate_percent must be numeric.', 'ameliastay_finance_charge_invalid_rate', 422, array('field' => 'rate_percent'));
        }
        return \number_format((float) $rate, 6, '.', '');
    }
    /**
     * Parse flat amount from DB or JSON.
     *
     * @param mixed $raw Raw value.
     *
     * @throws FinanceException When amount is invalid.
     */
    public static function parse_amount_cents_field($raw): int
    {
        if (null === $raw || '' === (string) $raw) {
            return 0;
        }
        if (\is_int($raw)) {
            return self::assert_amount_cents_range($raw);
        }
        if (\is_float($raw)) {
            if (!\is_finite($raw) || (float) (int) $raw !== $raw) {
                throw self::invalid_amount_exception();
            }
            return self::assert_amount_cents_range((int) $raw);
        }
        $s = \trim((string) $raw);
        if (!\ctype_digit($s)) {
            throw self::invalid_amount_exception();
        }
        return self::assert_amount_cents_range((int) $s);
    }
    /**
     * Assert parsed cents are valid.
     *
     * @param int $value Parsed cents.
     *
     * @throws FinanceException When value is out of range.
     */
    private static function assert_amount_cents_range(int $value): int
    {
        if ($value < 0 || $value > Money::MAX_CENTS) {
            throw new FinanceException('amount_cents is out of the allowed range.', 'ameliastay_finance_charge_invalid_rate', 422, array('field' => 'amount_cents'));
        }
        return $value;
    }
    /**
     * Build invalid amount exception.
     */
    private static function invalid_amount_exception(): FinanceException
    {
        return new FinanceException('amount_cents must be a non-negative integer.', 'ameliastay_finance_charge_invalid_rate', 422, array('field' => 'amount_cents'));
    }
    /**
     * Build missing rate exception.
     *
     * @param string $field Missing field.
     */
    private static function missing_rate_exception(string $field): FinanceException
    {
        return new FinanceException($field . ' is required when changing the charge type.', 'ameliastay_finance_charge_invalid_rate', 422, array('field' => $field));
    }
}
