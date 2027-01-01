<?php

/**
 * Builds normalized charge rule state arrays.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\Finance\ValueObject\ChargeKind;
use AmeliaStay\Domain\Finance\ValueObject\ChargeRuleBehaviour;
use AmeliaStay\Domain\Finance\ValueObject\ChargeType;
use AmeliaStay\Domain\Finance\ValueObject\PercentageBase;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Normalizes create/update payloads for ChargeRule.
 */
final class ChargeRuleStateBuilder
{
    /**
     * Build state from a row or request payload.
     *
     * @param array<string, mixed> $data Row or request fields.
     *
     * @return array<string, mixed>
     */
    public static function state_from_array(array $data): array
    {
        $raw_id = $data['id'] ?? null;
        $id = null !== $raw_id && (int) $raw_id > 0 ? new EntityId((int) $raw_id) : null;
        $charge_type = ChargeType::from_string((string) ($data['charge_type'] ?? ''));
        $rate_fields = \AmeliaStay\Domain\Finance\Service\ChargeRulePayloadHelper::rates_from_row_payload($charge_type, $data);
        $public_title = (string) ($data['public_title'] ?? $data['name'] ?? '');
        $internal_name = (string) ($data['internal_name'] ?? $data['name'] ?? $public_title);
        $accommodation_type_ids = \is_array($data['accommodation_type_ids'] ?? null) ? self::normalize_accommodation_type_ids($data['accommodation_type_ids']) : array();
        $all_accommodation_types = self::bool_field($data, 'applies_to_all_accommodation_types', \true);
        return array('id' => $id, 'property_id' => new EntityId((int) $data['property_id']), 'kind' => ChargeKind::from_string((string) ($data['kind'] ?? ChargeKind::Tax()->value)), 'internal_name' => $internal_name, 'public_title' => $public_title, 'code' => self::nullable_string($data['code'] ?? null), 'charge_type' => $charge_type, 'rate_percent' => $rate_fields['rate_percent'], 'percentage_base' => PercentageBase::from_string((string) ($data['percentage_base'] ?? PercentageBase::GrossAccommodation()->value)), 'amount_cents' => $rate_fields['amount_cents'], 'adult_amount_cents' => $rate_fields['adult_amount_cents'], 'child_amount_cents' => $rate_fields['child_amount_cents'], 'applies_to_adults' => self::bool_field($data, 'applies_to_adults', \true), 'applies_to_children' => self::bool_field($data, 'applies_to_children', \false), 'applies_to_all_accommodation_types' => $all_accommodation_types, 'accommodation_type_ids' => $all_accommodation_types ? array() : $accommodation_type_ids, 'starts_at' => self::nullable_string($data['starts_at'] ?? null), 'ends_at' => self::nullable_string($data['ends_at'] ?? null));
    }
    /**
     * Build behavior from a row or request payload.
     *
     * @param array<string, mixed> $data Row or request fields.
     */
    public static function behaviour_from_array(array $data): ChargeRuleBehaviour
    {
        return new ChargeRuleBehaviour(self::bool_field($data, 'is_inclusive', \false), self::bool_field($data, 'is_compound', \false), (int) ($data['sort_order'] ?? 0), self::nullable_positive_int($data['exemption_min_nights'] ?? null, 'exemption_min_nights'), self::nullable_positive_int($data['max_nights_charged'] ?? null, 'max_nights_charged'), self::bool_field($data, 'is_active', \true));
    }
    /**
     * Resolve update charge type.
     *
     * @param array<string, mixed> $state Current normalized state.
     * @param array<string, mixed> $data  Update fields.
     */
    public static function update_type(array $state, array $data): ChargeType
    {
        return isset($data['charge_type']) ? ChargeType::from_string((string) $data['charge_type']) : $state['charge_type'];
    }
    /**
     * Build updated state.
     *
     * @param ChargeRule           $rule      Existing rule.
     * @param array<string, mixed> $state     Current normalized state.
     * @param array<string, mixed> $data      Update fields.
     * @param ChargeType           $next_type Resolved type.
     *
     * @return array<string, mixed>
     */
    public static function state_from_update(ChargeRule $rule, array $state, array $data, ChargeType $next_type): array
    {
        $next_rates = \AmeliaStay\Domain\Finance\Service\ChargeRulePayloadHelper::rates_for_update($rule, $next_type, $data);
        $all_accommodation_types = self::bool_field_from_update($data, 'applies_to_all_accommodation_types', $state['applies_to_all_accommodation_types']);
        return array('id' => $state['id'], 'property_id' => $state['property_id'], 'kind' => isset($data['kind']) ? ChargeKind::from_string((string) $data['kind']) : $state['kind'], 'internal_name' => isset($data['internal_name']) ? (string) $data['internal_name'] : $state['internal_name'], 'public_title' => isset($data['public_title']) ? (string) $data['public_title'] : $state['public_title'], 'code' => \array_key_exists('code', $data) ? self::nullable_string($data['code']) : $state['code'], 'charge_type' => $next_type, 'rate_percent' => $next_rates['rate_percent'], 'percentage_base' => \array_key_exists('percentage_base', $data) ? PercentageBase::from_string((string) $data['percentage_base']) : $state['percentage_base'], 'amount_cents' => $next_rates['amount_cents'], 'adult_amount_cents' => $next_rates['adult_amount_cents'], 'child_amount_cents' => $next_rates['child_amount_cents'], 'applies_to_adults' => self::bool_field_from_update($data, 'applies_to_adults', $state['applies_to_adults']), 'applies_to_children' => self::bool_field_from_update($data, 'applies_to_children', $state['applies_to_children']), 'applies_to_all_accommodation_types' => $all_accommodation_types, 'accommodation_type_ids' => $all_accommodation_types ? array() : self::updated_accommodation_type_ids($state, $data), 'starts_at' => \array_key_exists('starts_at', $data) ? self::nullable_string($data['starts_at']) : $state['starts_at'], 'ends_at' => \array_key_exists('ends_at', $data) ? self::nullable_string($data['ends_at']) : $state['ends_at']);
    }
    /**
     * Build updated behavior.
     *
     * @param ChargeRuleBehaviour  $behaviour Existing behavior.
     * @param array<string, mixed> $data      Update fields.
     */
    public static function behaviour_from_update(ChargeRuleBehaviour $behaviour, array $data): ChargeRuleBehaviour
    {
        return new ChargeRuleBehaviour(self::bool_field_from_update($data, 'is_inclusive', $behaviour->is_inclusive), self::bool_field_from_update($data, 'is_compound', $behaviour->is_compound), isset($data['sort_order']) ? (int) $data['sort_order'] : $behaviour->sort_order, \array_key_exists('exemption_min_nights', $data) ? self::nullable_positive_int($data['exemption_min_nights'], 'exemption_min_nights') : $behaviour->exemption_min_nights, \array_key_exists('max_nights_charged', $data) ? self::nullable_positive_int($data['max_nights_charged'], 'max_nights_charged') : $behaviour->max_nights_charged, self::bool_field_from_update($data, 'is_active', $behaviour->is_active));
    }
    /**
     * Normalize accommodation type ids.
     *
     * @param array<int, mixed> $ids Raw ids.
     *
     * @return array<int, int>
     */
    public static function normalize_accommodation_type_ids(array $ids): array
    {
        $out = array();
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $out[] = $id;
            }
        }
        $out = \array_values(\array_unique($out));
        \sort($out);
        return $out;
    }
    /**
     * Resolve updated accommodation type ids.
     *
     * @param array<string, mixed> $state Current normalized state.
     * @param array<string, mixed> $data  Update fields.
     *
     * @return array<int, int>
     */
    private static function updated_accommodation_type_ids(array $state, array $data): array
    {
        if (\array_key_exists('accommodation_type_ids', $data) && \is_array($data['accommodation_type_ids'])) {
            return self::normalize_accommodation_type_ids($data['accommodation_type_ids']);
        }
        return self::normalize_accommodation_type_ids(\is_array($state['accommodation_type_ids']) ? $state['accommodation_type_ids'] : array());
    }
    /**
     * Normalize optional positive integer.
     *
     * @param mixed  $value Raw value.
     * @param string $field Field name.
     *
     * @throws FinanceException When value is not positive.
     */
    private static function nullable_positive_int($value, string $field): ?int
    {
        if (null === $value || '' === (string) $value) {
            return null;
        }
        $normalized = (int) $value;
        if ($normalized >= 1) {
            return $normalized;
        }
        $to_throw = new FinanceException(\sprintf('%s must be a positive integer. Received: %s', $field, (string) $value), 'ameliastay_finance_charge_invalid_type', 422, array('field' => $field));
        throw $to_throw;
    }
    /**
     * Normalize optional string.
     *
     * @param mixed $value Raw value.
     */
    private static function nullable_string($value): ?string
    {
        $value = null === $value ? '' : \trim((string) $value);
        return '' === $value ? null : $value;
    }
    /**
     * Read boolean from create payload.
     *
     * @param array<string, mixed> $data     Source data.
     * @param string               $field    Field name.
     * @param bool                 $fallback Default value.
     */
    private static function bool_field(array $data, string $field, bool $fallback): bool
    {
        if (!\array_key_exists($field, $data)) {
            return $fallback;
        }
        return (bool) (int) $data[$field];
    }
    /**
     * Read boolean from update payload.
     *
     * @param array<string, mixed> $data     Source data.
     * @param string               $field    Field name.
     * @param bool                 $fallback Fallback value.
     */
    private static function bool_field_from_update(array $data, string $field, bool $fallback): bool
    {
        return \array_key_exists($field, $data) ? (bool) $data[$field] : $fallback;
    }
}
