<?php

/**
 * Public charge-line mapping for persisted booking snapshots.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\ValueObject\ChargeKind;
use AmeliaStay\Domain\Finance\ValueObject\ChargeType;
use AmeliaStay\Domain\Finance\ValueObject\PercentageBase;
/**
 * Converts decimal-string persistence snapshots into the minor-unit REST shape.
 */
final class BookingChargeLineSnapshotMapper
{
    /**
     * Decode and normalize the calculated lines in a booking charge snapshot.
     *
     * Legacy snapshots contain charge-rule definitions rather than calculated
     * amounts. Those snapshots intentionally return no lines because presenting a
     * partial or reconstructed financial breakdown would be misleading.
     *
     * @param string|null $snapshot Stored charge snapshot JSON.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function from_json(?string $snapshot): array
    {
        if (null === $snapshot || '' === $snapshot) {
            return array();
        }
        $decoded = \json_decode($snapshot, \true);
        if (!\is_array($decoded) || !isset($decoded['lines']) || !\is_array($decoded['lines'])) {
            return array();
        }
        $lines = array();
        foreach ($decoded['lines'] as $line) {
            if (!\is_array($line)) {
                return array();
            }
            $mapped = self::map_line($line);
            if (null === $mapped) {
                return array();
            }
            $lines[] = $mapped;
        }
        return $lines;
    }
    /**
     * Normalize one calculated snapshot line.
     *
     * @param array<string, mixed> $line Stored line.
     *
     * @return array<string, mixed>|null
     */
    private static function map_line(array $line): ?array
    {
        $core = self::core_values($line);
        if (null === $core) {
            return null;
        }
        $tax_amount = self::tax_amount_cents($line, $core['kind'], $core['charge_amount']);
        if (null === $tax_amount) {
            return null;
        }
        $percentage_base = PercentageBase::tryFrom((string) ($line['percentage_base'] ?? PercentageBase::GrossAccommodation()->value));
        if (null === $percentage_base) {
            return null;
        }
        return array('rule_id' => $core['rule_id'], 'rule_name' => (string) $line['rule_name'], 'kind' => $core['kind']->value, 'charge_type' => $core['charge_type']->value, 'is_inclusive' => $core['is_inclusive'], 'base_amount_cents' => $core['base_amount'], 'charge_amount_cents' => $core['charge_amount'], 'tax_amount_cents' => $tax_amount, 'rate_percent' => isset($line['rate_percent']) ? (string) $line['rate_percent'] : null, 'unit_amount_cents' => self::nullable_non_negative_int($line['unit_amount_cents'] ?? null), 'adult_unit_amount_cents' => self::nullable_non_negative_int($line['adult_unit_amount_cents'] ?? null), 'child_unit_amount_cents' => self::nullable_non_negative_int($line['child_unit_amount_cents'] ?? null), 'applies_to_adults' => self::boolean($line['applies_to_adults'] ?? \false) ?? \false, 'applies_to_children' => self::boolean($line['applies_to_children'] ?? \false) ?? \false, 'charged_nights' => self::non_negative_int($line['charged_nights'] ?? 0) ?? 0, 'percentage_base' => $percentage_base->value, 'is_compound' => self::boolean($line['is_compound'] ?? \false) ?? \false);
    }
    /**
     * Read the required values shared by every public charge line.
     *
     * @param array<string, mixed> $line Stored line.
     *
     * @return array{rule_id:int, kind:ChargeKind, charge_type:ChargeType, base_amount:int, charge_amount:int, is_inclusive:bool}|null
     */
    private static function core_values(array $line): ?array
    {
        $rule_id = self::positive_int($line['rule_id'] ?? null);
        $kind = ChargeKind::tryFrom((string) ($line['kind'] ?? ''));
        $charge_type = ChargeType::tryFrom((string) ($line['charge_type'] ?? ''));
        $base_amount = self::money_cents($line, 'base_amount');
        $charge_amount = self::money_cents($line, 'charge_amount');
        $is_inclusive = self::boolean($line['is_inclusive'] ?? null);
        if (null === $rule_id || null === $kind || null === $charge_type || null === $base_amount || null === $charge_amount || null === $is_inclusive || !isset($line['rule_name'])) {
            return null;
        }
        return array('rule_id' => $rule_id, 'kind' => $kind, 'charge_type' => $charge_type, 'base_amount' => $base_amount, 'charge_amount' => $charge_amount, 'is_inclusive' => $is_inclusive);
    }
    /**
     * Resolve the required public tax-amount field.
     *
     * Fee lines use their charge amount because this field is retained for the
     * common tax/fee response contract.
     *
     * @param array<string, mixed> $line          Stored line.
     * @param ChargeKind           $kind          Charge kind.
     * @param int                  $charge_amount Applied amount in minor units.
     */
    private static function tax_amount_cents(array $line, ChargeKind $kind, int $charge_amount): ?int
    {
        if (ChargeKind::Fee() === $kind) {
            return $charge_amount;
        }
        return self::money_cents($line, 'tax_amount');
    }
    /**
     * Read a monetary value from either the public cents key or persisted decimal key.
     *
     * @param array<string, mixed> $line Line data.
     * @param string               $key  Decimal field base name.
     */
    private static function money_cents(array $line, string $key): ?int
    {
        $cents_key = $key . '_cents';
        if (\array_key_exists($cents_key, $line)) {
            return self::non_negative_int($line[$cents_key]);
        }
        if (!\array_key_exists($key, $line) || null === $line[$key]) {
            return null;
        }
        $value = \trim((string) $line[$key]);
        if (1 !== \preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            return null;
        }
        $parts = \explode('.', $value, 2);
        $fraction = \str_pad($parts[1] ?? '', 2, '0');
        return (int) $parts[0] * 100 + (int) $fraction;
    }
    /**
     * Normalize a positive integer.
     *
     * @param mixed $value Candidate value.
     */
    private static function positive_int($value): ?int
    {
        $integer = self::non_negative_int($value);
        return null !== $integer && $integer > 0 ? $integer : null;
    }
    /**
     * Normalize a nullable non-negative integer.
     *
     * @param mixed $value Candidate value.
     */
    private static function nullable_non_negative_int($value): ?int
    {
        return null === $value ? null : self::non_negative_int($value);
    }
    /**
     * Normalize a non-negative integer.
     *
     * @param mixed $value Candidate value.
     */
    private static function non_negative_int($value): ?int
    {
        if (!\is_int($value) && !(\is_string($value) && \ctype_digit($value))) {
            return null;
        }
        $integer = (int) $value;
        return $integer >= 0 ? $integer : null;
    }
    /**
     * Normalize a persisted boolean.
     *
     * @param mixed $value Candidate value.
     */
    private static function boolean($value): ?bool
    {
        if (\is_bool($value)) {
            return $value;
        }
        if (0 === $value || '0' === $value) {
            return \false;
        }
        if (1 === $value || '1' === $value) {
            return \true;
        }
        return null;
    }
}
