<?php

/**
 * Derivation PATCH key detection and field merging (keeps RatePlan method count down).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Service\RatePlanValidation;
use AmeliaStay\Domain\RatePlan\ValueObject\RatePlanDerivationState;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Stateless helpers for rate plan derivation PATCH handling.
 */
final class RatePlanDerivationPatchAssistant
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Whether the payload touches any derivation-related key.
     *
     * @param array<string, mixed> $data Payload.
     *
     * @return bool
     */
    public static function derivation_payload_touched(array $data): bool
    {
        $keys = array('parent_rate_plan_id', 'derivation_type', 'derivation_value', 'cost_floor', 'cascade_stop_sell');
        foreach ($keys as $k) {
            if (\array_key_exists($k, $data)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Next parent id after PATCH semantics.
     *
     * @param RatePlanDerivationState $current Current derivation state.
     * @param array<string, mixed>    $data    Payload.
     *
     * @return EntityId|null
     */
    public static function resolve_next_parent(RatePlanDerivationState $current, array $data): ?EntityId
    {
        return \array_key_exists('parent_rate_plan_id', $data) ? \AmeliaStay\Domain\RatePlan\Entity\RatePlanAssembly::parse_optional_entity_id_for_patch($data['parent_rate_plan_id']) : $current->get_parent_rate_plan_entity_id();
    }
    /**
     * Merge incoming derivation fields with current state when derived.
     *
     * @param RatePlanDerivationState $current     Current derivation state.
     * @param array<string, mixed>    $data        Payload.
     * @param bool                    $is_derived  Whether the next state has a parent.
     *
     * @return array{type: mixed, value: mixed, floor: mixed, cascade: mixed}
     */
    public static function merge_derivation_inputs(RatePlanDerivationState $current, array $data, bool $is_derived): array
    {
        if (!$is_derived) {
            return array('type' => null, 'value' => null, 'floor' => null, 'cascade' => \true);
        }
        $next_type_raw = \array_key_exists('derivation_type', $data) ? $data['derivation_type'] : null;
        $current_type = $current->get_derivation_type();
        $value = \array_key_exists('derivation_value', $data) ? $data['derivation_value'] : (self::derivation_type_is_changing($next_type_raw, $current_type) ? null : self::current_derivation_scalar_for_normalize($current));
        $floor = \array_key_exists('cost_floor', $data) ? $data['cost_floor'] : $current->get_cost_floor_cents();
        return array('type' => null !== $next_type_raw ? $next_type_raw : $current_type, 'value' => $value, 'floor' => $floor, 'cascade' => \array_key_exists('cascade_stop_sell', $data) ? $data['cascade_stop_sell'] : $current->is_cascade_stop_sell());
    }
    /**
     * Whether PATCH supplies a derivation_type that differs from the persisted type.
     *
     * @param mixed $next_type_raw Incoming type or null if omitted.
     * @param mixed $current_type  Stored type.
     *
     * @return bool
     */
    private static function derivation_type_is_changing($next_type_raw, $current_type): bool
    {
        return null !== $next_type_raw && (null === $current_type || \trim((string) $next_type_raw) !== \trim((string) $current_type));
    }
    /**
     * Raw derivation_value for normalize when the PATCH omits it.
     *
     * @param RatePlanDerivationState $current Current state.
     *
     * @return float|int|null
     */
    private static function current_derivation_scalar_for_normalize(RatePlanDerivationState $current)
    {
        if (RatePlanValidation::DERIVATION_PERCENTAGE === $current->get_derivation_type()) {
            return $current->get_derivation_percentage_factor();
        }
        if (RatePlanValidation::DERIVATION_FIXED === $current->get_derivation_type()) {
            return $current->get_derivation_fixed_delta_cents();
        }
        return null;
    }
}
