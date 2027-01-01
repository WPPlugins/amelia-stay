<?php

/**
 * Shared validation helpers for rate plan aggregate.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Validates and normalizes rate plan input payload values.
 */
final class RatePlanValidation
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Validate and normalize rate plan name.
     *
     * @param string $name Raw name.
     *
     * @return string
     *
     * @throws PricingException When value is invalid.
     */
    public static function assert_name(string $name): string
    {
        $name = \trim($name);
        if ('' === $name) {
            throw new PricingException('Rate plan name is required.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'name'));
        }
        if (\mb_strlen($name, 'UTF-8') > 200) {
            throw new PricingException('Rate plan name is too long.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'name'));
        }
        return $name;
    }
    /**
     * Validate and normalize slug.
     *
     * @param string $slug Raw slug (already sanitized in REST layer).
     *
     * @return string
     *
     * @throws PricingException When value is invalid.
     */
    public static function assert_slug(string $slug): string
    {
        $slug = \trim($slug);
        if ('' === $slug) {
            throw new PricingException('Rate plan slug is required.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'slug'));
        }
        if (\mb_strlen($slug, 'UTF-8') > 200) {
            throw new PricingException('Rate plan slug is too long.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'slug'));
        }
        if (!\preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new PricingException('Rate plan slug format is invalid.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'slug'));
        }
        return $slug;
    }
    /**
     * Normalize optional description.
     *
     * @param mixed $value Raw value.
     *
     * @return string|null
     *
     * @throws PricingException When invalid.
     */
    public static function normalize_description($value): ?string
    {
        if (null === $value || '' === $value) {
            return null;
        }
        if (!\is_string($value)) {
            throw new PricingException('Description must be a string.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'description'));
        }
        $str = \trim($value);
        if ('' === $str) {
            return null;
        }
        if (\mb_strlen($str, 'UTF-8') > 65535) {
            throw new PricingException('Description is too long.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'description'));
        }
        return $str;
    }
    /**
     * Validate sort order.
     *
     * @param int $sort_order Sort order.
     *
     * @return int
     *
     * @throws PricingException When negative.
     */
    public static function assert_sort_order(int $sort_order): int
    {
        if ($sort_order < 0) {
            throw new PricingException('Sort order cannot be negative.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'sort_order'));
        }
        return $sort_order;
    }
    /**
     * Validate rate plan status.
     *
     * @param string $status Raw status.
     *
     * @return LifecycleStatus
     *
     * @throws PricingException When invalid.
     */
    public static function assert_status(string $status): LifecycleStatus
    {
        $parsed = LifecycleStatus::tryFrom(\trim($status));
        if (null === $parsed) {
            throw new PricingException('Invalid rate plan status.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'status'));
        }
        return $parsed;
    }
    /**
     * Normalize is_public flag.
     *
     * @param mixed $value Raw value.
     *
     * @return bool
     */
    public static function normalize_is_public($value): bool
    {
        if (null === $value) {
            return \true;
        }
        return (bool) $value;
    }
    /**
     * Parse positive property id from mixed input.
     *
     * @param mixed $value Raw property id.
     *
     * @return int
     *
     * @throws PricingException When invalid.
     */
    public static function assert_property_id($value): int
    {
        $id = (int) $value;
        if ($id < 1) {
            throw new PricingException('Property id must be a positive integer.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'property_id'));
        }
        return $id;
    }
    public const DERIVATION_PERCENTAGE = 'percentage';
    public const DERIVATION_FIXED = 'fixed';
    /**
     * Normalize derivation fields: parent set iff type+value set; optional cost floor and cascade flag.
     *
     * @param EntityId|null $parent_id          Parent FK or null for base plans.
     * @param mixed         $derivation_type    Raw type.
     * @param mixed         $derivation_value   Raw value (percentage factor or fixed delta in cents).
     * @param mixed         $cost_floor         Optional floor in cents (minor units).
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
    public static function normalize_derivation_fields(?EntityId $parent_id, $derivation_type, $derivation_value, $cost_floor, $cascade_stop_sell): array
    {
        return \AmeliaStay\Domain\RatePlan\Service\RatePlanDerivationNormalizer::normalize_fields($parent_id, $derivation_type, $derivation_value, $cost_floor, $cascade_stop_sell);
    }
    /**
     * Normalize minimum advance booking hours (0 = disabled; column is SMALLINT UNSIGNED).
     *
     * @param mixed $value Raw value.
     *
     * @return int
     *
     * @throws PricingException When out of range.
     */
    public static function normalize_min_advance_hours($value): int
    {
        if (null === $value || '' === $value) {
            return 0;
        }
        $hours = self::parse_min_advance_hours_int($value);
        if (null === $hours) {
            throw new PricingException('min_advance_hours must be a non-negative integer.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'min_advance_hours'));
        }
        if ($hours < 0 || $hours > 65535) {
            throw new PricingException('min_advance_hours is out of range.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'min_advance_hours'));
        }
        return $hours;
    }
    /**
     * Parse a strict non-negative integer (no scientific notation or decimals).
     *
     * @param mixed $value Raw value.
     *
     * @return int|null Parsed int or null when the shape is invalid.
     */
    private static function parse_min_advance_hours_int($value): ?int
    {
        if (\is_int($value)) {
            return $value;
        }
        if (\is_string($value) && 1 === \preg_match('/^\d+$/', $value)) {
            return (int) $value;
        }
        if (\is_float($value) && $value >= 0 && $value <= 65535 && (float) (int) $value === $value) {
            return (int) $value;
        }
        return null;
    }
}
