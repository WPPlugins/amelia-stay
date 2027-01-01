<?php

/**
 * Builds validated nightly rate parts from payloads and database rows.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\RatePlan\Service\NightlyRateValidation;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\UtcTimestamps;
/**
 * Heavy validation for NightlyRate named constructors.
 */
final class NightlyRateAssembly
{
    /**
     * Normalized components for a new nightly rate.
     *
     * @param array<string, mixed> $data Input payload.
     *
     * @return array{
     *   property_id: EntityId,
     *   rate_plan_id: EntityId,
     *   accommodation_type_id: EntityId,
     *   date: string,
     *   amount_cents: int,
     *   amount_adjusted_cents: int,
     *   currency: CurrencyCode,
     *   is_override: bool
     * }
     *
     * @throws PricingException When validation fails.
     */
    public static function parts_for_create(array $data): array
    {
        $property_id = self::assert_required_id($data, 'property_id');
        $rate_plan_id = self::assert_required_id($data, 'rate_plan_id');
        $accommodation_type_id = self::assert_required_id($data, 'accommodation_type_id');
        $date = NightlyRateValidation::assert_date((string) ($data['date'] ?? ''));
        $currency = new CurrencyCode((string) ($data['currency'] ?? ''));
        if (isset($data['amount_cents'], $data['amount_adjusted_cents'])) {
            $amount = NightlyRateValidation::assert_amount_cents($data['amount_cents']);
            $amount_adjusted = NightlyRateValidation::assert_amount_cents($data['amount_adjusted_cents']);
        } else {
            $amount = NightlyRateValidation::assert_amount($data['amount'] ?? '');
            $amount_adjusted = NightlyRateValidation::assert_amount($data['amount_adjusted'] ?? '');
        }
        $is_override = \false;
        if (isset($data['is_override'])) {
            $parsed = \filter_var($data['is_override'], \FILTER_VALIDATE_BOOLEAN, \FILTER_NULL_ON_FAILURE);
            if (null === $parsed) {
                throw new PricingException('Nightly rate requires a valid is_override flag.', 'ameliastay_rate_plan_invalid_field', 422, array('field' => 'is_override'));
            }
            $is_override = $parsed;
        }
        return array('property_id' => new EntityId($property_id), 'rate_plan_id' => new EntityId($rate_plan_id), 'accommodation_type_id' => new EntityId($accommodation_type_id), 'date' => $date, 'amount_cents' => $amount, 'amount_adjusted_cents' => $amount_adjusted, 'currency' => $currency, 'is_override' => $is_override);
    }
    /**
     * Normalized components from a database row.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @return array{
     *   id: EntityId,
     *   property_id: EntityId,
     *   rate_plan_id: EntityId,
     *   accommodation_type_id: EntityId,
     *   date: string,
     *   amount_cents: int,
     *   amount_adjusted_cents: int,
     *   currency: CurrencyCode,
     *   is_override: bool,
     *   timestamps: UtcTimestamps
     * }
     *
     * @throws PricingException When required fields are invalid.
     */
    public static function parts_for_row(array $row): array
    {
        $id = self::assert_required_id($row, 'id');
        $property_id = self::assert_required_id($row, 'property_id');
        $rate_plan_id = self::assert_required_id($row, 'rate_plan_id');
        $accommodation_type_id = self::assert_required_id($row, 'accommodation_type_id');
        $date = NightlyRateValidation::assert_date((string) ($row['date'] ?? ''));
        $amount = NightlyRateValidation::assert_amount_cents($row['amount_cents'] ?? null);
        $amount_adjusted = NightlyRateValidation::assert_amount_cents($row['amount_adjusted_cents'] ?? null);
        $currency = new CurrencyCode((string) ($row['currency'] ?? ''));
        $timestamps = (new UtcTimestamps())->stamp((string) ($row['created_at'] ?? ''), (string) ($row['updated_at'] ?? ''));
        $is_override = isset($row['is_override']) && 1 === (int) $row['is_override'];
        return array('id' => new EntityId($id), 'property_id' => new EntityId($property_id), 'rate_plan_id' => new EntityId($rate_plan_id), 'accommodation_type_id' => new EntityId($accommodation_type_id), 'date' => $date, 'amount_cents' => $amount, 'amount_adjusted_cents' => $amount_adjusted, 'currency' => $currency, 'is_override' => $is_override, 'timestamps' => $timestamps);
    }
    /**
     * Parse and validate a required positive integer id.
     *
     * @param array<string, mixed> $data  Data array.
     * @param string               $field Field name.
     *
     * @return int
     *
     * @throws PricingException When invalid.
     */
    private static function assert_required_id(array $data, string $field): int
    {
        $raw = $data[$field] ?? null;
        $value = \filter_var($raw, \FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
        if (\false === $value) {
            throw new PricingException(\sprintf('Nightly rate requires a valid %s.', \esc_html($field)), 'ameliastay_rate_plan_invalid_field', 422, array('field' => \esc_html($field)));
        }
        return (int) $value;
    }
}
