<?php

/**
 * Builds validated rate plan parts from payloads and database rows.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Service\RatePlanValidation;
use AmeliaStay\Domain\RatePlan\ValueObject\DowAdjustment;
use AmeliaStay\Domain\RatePlan\ValueObject\MealPlan;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Domain\Shared\ValueObject\UtcTimestamps;
/**
 * Heavy validation for RatePlan named constructors (keeps aggregate complexity low).
 */
final class RatePlanAssembly
{
    /**
     * Normalized components for a new rate plan.
     *
     * @param array<string, mixed> $data Input payload.
     *
     * @return array{
     *   property_id: EntityId,
     *   parent_rate_plan_id: EntityId|null,
     *   name: string,
     *   slug: string,
     *   description: string|null,
     *   meal_plan: MealPlan|null,
     *   is_public: bool,
     *   cancellation_policy_id: EntityId|null,
     *   derivation_type: string|null,
     *   percentage_factor: float|null,
     *   fixed_delta_cents: int|null,
     *   cost_floor_cents: int|null,
     *   cascade_stop_sell: bool,
     *   min_advance_hours: int,
     *   dow_adjustment: DowAdjustment,
     *   sort_order: int,
     *   status: LifecycleStatus,
     *   property_id_int: int,
     *   slug_value: string
     * }
     *
     * @throws PricingException When validation fails.
     */
    public static function parts_for_create(array $data): array
    {
        $pid = RatePlanValidation::assert_property_id($data['property_id'] ?? 0);
        $name = RatePlanValidation::assert_name((string) ($data['name'] ?? ''));
        $slug = RatePlanValidation::assert_slug((string) ($data['slug'] ?? ''));
        $description = RatePlanValidation::normalize_description($data['description'] ?? null);
        $meal_plan = MealPlan::from_input($data['meal_plan'] ?? null);
        $is_public = RatePlanValidation::normalize_is_public($data['is_public'] ?? \true);
        $dow_adjustment = new DowAdjustment($data['dow_adjustment'] ?? null);
        $sort_order = isset($data['sort_order']) ? RatePlanValidation::assert_sort_order((int) $data['sort_order']) : 0;
        $status = isset($data['status']) ? RatePlanValidation::assert_status((string) $data['status']) : LifecycleStatus::Active();
        if (LifecycleStatus::Deleted() === $status) {
            throw new PricingException('Cannot create a rate plan with deleted status.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'status'));
        }
        $parent_rate_plan_id = self::parse_optional_entity_id($data['parent_rate_plan_id'] ?? null);
        $cancellation_policy_id = self::parse_optional_entity_id($data['cancellation_policy_id'] ?? null);
        $derivation = RatePlanValidation::normalize_derivation_fields($parent_rate_plan_id, $data['derivation_type'] ?? null, $data['derivation_value'] ?? null, $data['cost_floor'] ?? null, $data['cascade_stop_sell'] ?? null);
        $min_advance_hours = RatePlanValidation::normalize_min_advance_hours($data['min_advance_hours'] ?? 0);
        return array('property_id' => new EntityId($pid), 'parent_rate_plan_id' => $parent_rate_plan_id, 'name' => $name, 'slug' => $slug, 'description' => $description, 'meal_plan' => $meal_plan, 'is_public' => $is_public, 'cancellation_policy_id' => $cancellation_policy_id, 'derivation_type' => $derivation['derivation_type'], 'percentage_factor' => $derivation['percentage_factor'], 'fixed_delta_cents' => $derivation['fixed_delta_cents'], 'cost_floor_cents' => $derivation['cost_floor_cents'], 'cascade_stop_sell' => $derivation['cascade_stop_sell'], 'min_advance_hours' => $min_advance_hours, 'dow_adjustment' => $dow_adjustment, 'sort_order' => $sort_order, 'status' => $status, 'property_id_int' => $pid, 'slug_value' => $slug);
    }
    /**
     * Normalized components from a database row.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return array{
     *   id: EntityId,
     *   property_id: EntityId,
     *   parent_rate_plan_id: EntityId|null,
     *   name: string,
     *   slug: string,
     *   description: string|null,
     *   meal_plan: MealPlan|null,
     *   is_public: bool,
     *   cancellation_policy_id: EntityId|null,
     *   has_booking_policy: bool,
     *   derivation_type: string|null,
     *   percentage_factor: float|null,
     *   fixed_delta_cents: int|null,
     *   cost_floor_cents: int|null,
     *   cascade_stop_sell: bool,
     *   min_advance_hours: int,
     *   dow_adjustment: DowAdjustment,
     *   sort_order: int,
     *   status: LifecycleStatus,
     *   timestamps: UtcTimestamps
     * }
     *
     * @throws PricingException When id or property_id is invalid.
     */
    public static function parts_for_row(array $row): array
    {
        $id_value = self::assert_row_id($row, 'id');
        $property_id = self::assert_row_id($row, 'property_id');
        $name = RatePlanValidation::assert_name((string) ($row['name'] ?? ''));
        $slug = RatePlanValidation::assert_slug((string) ($row['slug'] ?? ''));
        $description = RatePlanValidation::normalize_description($row['description'] ?? null);
        $is_public = (bool) ($row['is_public'] ?? \true);
        $dow_adjustment = self::dow_adjustment_from_row($row);
        $parent_rate_plan_id = self::parse_optional_entity_id($row['parent_rate_plan_id'] ?? null);
        $cancellation_policy_id = self::parse_optional_entity_id($row['cancellation_policy_id'] ?? null);
        $derivation = RatePlanValidation::normalize_derivation_fields($parent_rate_plan_id, $row['derivation_type'] ?? null, $row['derivation_value'] ?? null, $row['cost_floor'] ?? null, isset($row['cascade_stop_sell']) ? (bool) (int) $row['cascade_stop_sell'] : null);
        $min_advance_hours = RatePlanValidation::normalize_min_advance_hours($row['min_advance_hours'] ?? 0);
        $timestamps = (new UtcTimestamps())->stamp((string) ($row['created_at'] ?? ''), (string) ($row['updated_at'] ?? ''));
        return array('id' => new EntityId($id_value), 'property_id' => new EntityId($property_id), 'parent_rate_plan_id' => $parent_rate_plan_id, 'name' => $name, 'slug' => $slug, 'description' => $description, 'meal_plan' => MealPlan::from_storage($row['meal_plan'] ?? null), 'is_public' => $is_public, 'cancellation_policy_id' => $cancellation_policy_id, 'has_booking_policy' => !isset($row['has_booking_policy']) || 1 === (int) $row['has_booking_policy'], 'derivation_type' => $derivation['derivation_type'], 'percentage_factor' => $derivation['percentage_factor'], 'fixed_delta_cents' => $derivation['fixed_delta_cents'], 'cost_floor_cents' => $derivation['cost_floor_cents'], 'cascade_stop_sell' => $derivation['cascade_stop_sell'], 'min_advance_hours' => $min_advance_hours, 'dow_adjustment' => $dow_adjustment, 'sort_order' => RatePlanValidation::assert_sort_order((int) ($row['sort_order'] ?? 0)), 'status' => RatePlanValidation::assert_status((string) ($row['status'] ?? 'active')), 'timestamps' => $timestamps);
    }
    /**
     * Validate a required positive integer column from a DB row.
     *
     * @param array<string, mixed> $row   Database row.
     * @param string               $field Column name.
     *
     * @return int
     *
     * @throws PricingException When invalid.
     */
    private static function assert_row_id(array $row, string $field): int
    {
        $value = 0;
        if (isset($row[$field])) {
            $raw = $row[$field];
            if (\is_int($raw)) {
                $value = $raw;
            } elseif (\is_string($raw)) {
                $raw = \trim($raw);
                if ('' !== $raw && \ctype_digit($raw)) {
                    $value = (int) $raw;
                }
            }
        }
        if ($value < 1) {
            throw new PricingException(\sprintf('Cannot reconstitute rate plan without a valid %s.', \esc_html($field)), 'ameliastay_rate_plan_invalid_field', 422, array('field' => \esc_html($field)));
        }
        return $value;
    }
    /**
     * Parse parent id for PATCH: null clears the parent (base plan).
     *
     * @param mixed $value Raw value (null, int, numeric string).
     *
     * @return EntityId|null
     *
     * @throws PricingException When a non-empty value is not a positive integer.
     */
    public static function parse_optional_entity_id_for_patch($value): ?EntityId
    {
        if (null === $value || '' === $value) {
            return null;
        }
        $entity_id = self::parse_optional_entity_id($value);
        if (null === $entity_id) {
            throw new PricingException('parent_rate_plan_id must be a positive integer or null.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'parent_rate_plan_id'));
        }
        return $entity_id;
    }
    /**
     * Parse a positive integer id into EntityId or null.
     *
     * @param mixed $value Raw id from request or row.
     *
     * @return EntityId|null
     */
    private static function parse_optional_entity_id($value): ?EntityId
    {
        if (null === $value || '' === $value) {
            return null;
        }
        $int = 0;
        if (\is_int($value)) {
            $int = $value;
        } elseif (\is_string($value)) {
            $value = \trim($value);
            if ('' === $value || !\ctype_digit($value)) {
                return null;
            }
            $int = (int) $value;
        } else {
            return null;
        }
        if ($int < 1) {
            return null;
        }
        return new EntityId($int);
    }
    /**
     * Build DowAdjustment from row JSON column.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return DowAdjustment
     */
    private static function dow_adjustment_from_row(array $row): DowAdjustment
    {
        $raw = $row['dow_adjustment'] ?? null;
        if (null === $raw || '' === $raw) {
            return new DowAdjustment(null);
        }
        if (\is_array($raw)) {
            return new DowAdjustment($raw);
        }
        if (\is_string($raw)) {
            return DowAdjustment::from_json($raw);
        }
        return new DowAdjustment(null);
    }
}
