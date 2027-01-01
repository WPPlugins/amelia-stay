<?php

/**
 * Normalizes derivation columns for create/update (extracted for PHPMD class complexity).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Derivation field normalization used by {@see RatePlanValidation::normalize_derivation_fields()}.
 */
final class RatePlanDerivationNormalizer
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Normalize derivation fields: parent set iff type+value set; optional cost floor and cascade flag.
     *
     * @param EntityId|null $parent_id          Parent FK or null for base plans.
     * @param mixed         $derivation_type    Raw type.
     * @param mixed         $derivation_value   Raw value (percentage factor or fixed delta in cents).
     * @param mixed         $cost_floor         Optional floor in minor units (cents).
     * @param mixed         $cascade_stop_sell  Optional bool, default true when derived.
     *
     * @return array{
     *   derivation_type: string|null,
     *   percentage_factor: float|null,
     *   fixed_delta_cents: int|null,
     *   cost_floor_cents: int|null,
     *   cascade_stop_sell: bool
     * }
     *
     * @throws PricingException When inconsistent.
     */
    public static function normalize_fields(?EntityId $parent_id, $derivation_type, $derivation_value, $cost_floor, $cascade_stop_sell): array
    {
        if (null !== $parent_id) {
            return self::normalize_with_parent($derivation_type, $derivation_value, $cost_floor, $cascade_stop_sell);
        }
        return self::normalize_base_plan($derivation_type, $derivation_value, $cost_floor);
    }
    /**
     * Normalize derivation columns when parent_rate_plan_id is set.
     *
     * @param mixed $derivation_type   Raw type.
     * @param mixed $derivation_value  Raw value.
     * @param mixed $cost_floor        Optional floor (cents).
     * @param mixed $cascade_stop_sell Raw cascade flag.
     *
     * @return array{
     *   derivation_type: string|null,
     *   percentage_factor: float|null,
     *   fixed_delta_cents: int|null,
     *   cost_floor_cents: int|null,
     *   cascade_stop_sell: bool
     * }
     *
     * @throws PricingException When inconsistent.
     */
    private static function normalize_with_parent($derivation_type, $derivation_value, $cost_floor, $cascade_stop_sell): array
    {
        $type_raw = self::require_derived_derivation_type_and_value($derivation_type, $derivation_value);
        $floor_cents = self::normalize_optional_cost_floor_cents($cost_floor);
        $cascade = self::normalize_cascade_stop_sell($cascade_stop_sell, \true);
        if (\AmeliaStay\Domain\RatePlan\Service\RatePlanValidation::DERIVATION_PERCENTAGE === $type_raw) {
            return array('derivation_type' => $type_raw, 'percentage_factor' => self::parse_percentage_factor($derivation_value), 'fixed_delta_cents' => null, 'cost_floor_cents' => $floor_cents, 'cascade_stop_sell' => $cascade);
        }
        return array('derivation_type' => $type_raw, 'percentage_factor' => null, 'fixed_delta_cents' => self::assert_integer_cents($derivation_value, 'derivation_value'), 'cost_floor_cents' => $floor_cents, 'cascade_stop_sell' => $cascade);
    }
    /**
     * Require non-empty derivation_type and derivation_value for derived plans; return trimmed type.
     *
     * @param mixed $derivation_type  Raw type.
     * @param mixed $derivation_value Raw value.
     *
     * @return string
     *
     * @throws PricingException When missing or unknown type.
     */
    private static function require_derived_derivation_type_and_value($derivation_type, $derivation_value): string
    {
        $type_raw = null === $derivation_type || '' === $derivation_type ? null : \trim((string) $derivation_type);
        $has_type = null !== $type_raw;
        $has_value = null !== $derivation_value && '' !== $derivation_value;
        if (!$has_type || !$has_value) {
            throw new PricingException('Derived rate plans require derivation_type and derivation_value.', 'ameliastay_rate_plan_invalid_derivation', 422, array('field' => 'derivation'));
        }
        if (\AmeliaStay\Domain\RatePlan\Service\RatePlanValidation::DERIVATION_PERCENTAGE !== $type_raw && \AmeliaStay\Domain\RatePlan\Service\RatePlanValidation::DERIVATION_FIXED !== $type_raw) {
            throw new PricingException('derivation_type must be percentage or fixed.', 'ameliastay_rate_plan_invalid_derivation', 422, array('field' => 'derivation_type'));
        }
        return $type_raw;
    }
    /**
     * Parse and validate a percentage derivation factor.
     *
     * @param mixed $derivation_value Raw value.
     *
     * @return float
     *
     * @throws PricingException When not a finite numeric factor.
     */
    private static function parse_percentage_factor($derivation_value): float
    {
        if (!\is_numeric($derivation_value)) {
            throw new PricingException('derivation_value must be numeric for percentage rules.', 'ameliastay_rate_plan_invalid_derivation', 422, array('field' => 'derivation_value'));
        }
        $factor = (float) $derivation_value;
        if (!\is_finite($factor)) {
            throw new PricingException('Percentage derivation factor must be finite.', 'ameliastay_rate_plan_invalid_derivation', 422, array('field' => 'derivation_value'));
        }
        return $factor;
    }
    /**
     * Clear derivation when no parent; reject orphan derivation keys.
     *
     * @param mixed $derivation_type  Raw type.
     * @param mixed $derivation_value Raw value.
     * @param mixed $cost_floor       Optional floor.
     *
     * @return array{
     *   derivation_type: null,
     *   percentage_factor: null,
     *   fixed_delta_cents: null,
     *   cost_floor_cents: null,
     *   cascade_stop_sell: bool
     * }
     *
     * @throws PricingException When orphan fields are present.
     */
    private static function normalize_base_plan($derivation_type, $derivation_value, $cost_floor): array
    {
        $type_raw = null === $derivation_type || '' === $derivation_type ? null : \trim((string) $derivation_type);
        $has_type = null !== $type_raw;
        $has_value = null !== $derivation_value && '' !== $derivation_value;
        if ($has_type || $has_value || null !== self::normalize_optional_cost_floor_cents($cost_floor)) {
            throw new PricingException('Derivation fields require parent_rate_plan_id.', 'ameliastay_rate_plan_invalid_derivation', 422, array('field' => 'derivation'));
        }
        return array('derivation_type' => null, 'percentage_factor' => null, 'fixed_delta_cents' => null, 'cost_floor_cents' => null, 'cascade_stop_sell' => \true);
    }
    /**
     * Require a whole-number cent amount (signed allowed for fixed deltas).
     *
     * @param mixed  $value     Raw input.
     * @param string $field_key Error field key.
     *
     * @return int
     *
     * @throws PricingException When not a whole cent value.
     */
    private static function assert_integer_cents($value, string $field_key): int
    {
        if (!\is_numeric($value)) {
            throw new PricingException('Value must be numeric (integer cents).', 'ameliastay_rate_plan_invalid_derivation', 422, array('field' => \esc_html($field_key)));
        }
        $as_float = (float) $value;
        if (!\is_finite($as_float)) {
            throw new PricingException('Value must be finite.', 'ameliastay_rate_plan_invalid_derivation', 422, array('field' => \esc_html($field_key)));
        }
        $cents = (int) \round($as_float, 0, \PHP_ROUND_HALF_UP);
        if (\abs($as_float - (float) $cents) > 1.0E-6) {
            throw new PricingException('Fixed monetary derivation fields must be whole cent integers.', 'ameliastay_rate_plan_invalid_derivation', 422, array('field' => \esc_html($field_key)));
        }
        if (\abs($cents) > Money::MAX_CENTS) {
            throw new PricingException('Amount exceeds maximum allowed value.', 'ameliastay_rate_plan_invalid_derivation', 422, array('field' => \esc_html($field_key)));
        }
        return $cents;
    }
    /**
     * Normalize optional cost floor to non-negative cents or null.
     *
     * @param mixed $value Raw cost floor (cents).
     *
     * @return int|null
     *
     * @throws PricingException When invalid.
     */
    private static function normalize_optional_cost_floor_cents($value): ?int
    {
        if (null === $value || '' === $value) {
            return null;
        }
        $cents = self::assert_integer_cents($value, 'cost_floor');
        if ($cents < 0) {
            throw new PricingException('cost_floor cannot be negative.', 'ameliastay_rate_plan_invalid_derivation', 422, array('field' => 'cost_floor'));
        }
        return $cents;
    }
    /**
     * Normalize cascade_stop_sell to boolean.
     *
     * @param mixed $value          Raw cascade flag.
     * @param bool  $fallback_value Value when raw input is null.
     *
     * @return bool
     */
    private static function normalize_cascade_stop_sell($value, bool $fallback_value): bool
    {
        if (null === $value) {
            return $fallback_value;
        }
        $parsed = \filter_var($value, \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE);
        return null === $parsed ? $fallback_value : $parsed;
    }
}
