<?php

/**
 * Field-level restriction edits shared by pricing writers.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\RatePlan\Service;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps untouched values, including each distinct value in a mixed selection.
 */
final class PricingRestrictionPatch
{
    /** Longest minimum stay that can be set: no longer stay can be booked. A stored longer one stays readable and can be removed. */
    public const MAX_NEW_MIN_LOS = 90;
    /** Default values for a direct restriction row. */
    public const DEFAULTS = array('min_los' => null, 'max_los' => null, 'cta' => \false, 'ctd' => \false, 'stop_sell' => \false);
    /**
     * Normalize all fields to explicit keep/set/clear instructions.
     *
     * @param mixed $input Request patch.
     * @return array<string, array<string, mixed>>
     */
    public static function normalize($input): array
    {
        if (!is_array($input) || array_diff(array_keys($input), array_keys(self::DEFAULTS))) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('invalid_restriction');
        }
        $patch = array();
        foreach (self::DEFAULTS as $field => $off_value) {
            $edit = $input[$field] ?? array('action' => 'keep');
            $patch[$field] = self::instruction($edit, $off_value);
        }
        if (self::MAX_NEW_MIN_LOS < ($patch['min_los']['value'] ?? 0)) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('min_los_too_long');
        }
        return $patch;
    }
    /**
     * Validate a single instruction without coercing strings or fractions.
     *
     * @param mixed $edit Field instruction.
     * @param mixed $off_value Off value.
     * @return array<string, mixed>
     */
    private static function instruction($edit, $off_value): array
    {
        if (!is_array($edit) || !in_array($edit['action'] ?? '', array('keep', 'set', 'clear'), \true)) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('invalid_restriction');
        }
        if (array_diff(array_keys($edit), 'set' === $edit['action'] ? array('action', 'value') : array('action'))) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('invalid_restriction');
        }
        if ('set' !== $edit['action']) {
            return array('action' => $edit['action']);
        }
        $value = $edit['value'] ?? null;
        if (null === $off_value) {
            $value = \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::integer($value);
            if ($value > 255) {
                \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('invalid_los');
            }
        } elseif (!is_bool($value)) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('invalid_restriction');
        }
        return array('action' => 'set', 'value' => $value);
    }
    /**
     * Merge into one stored row and validate the resulting LOS pair.
     *
     * @param array<string, mixed>                $row Direct stored row or empty defaults.
     * @param array<string, array<string, mixed>> $patch Normalized patch.
     * @return array<string, mixed>
     */
    public static function apply(array $row, array $patch): array
    {
        foreach (self::DEFAULTS as $field => $off_value) {
            $edit = $patch[$field];
            if ('clear' === $edit['action']) {
                $row[$field] = $off_value;
            }
            if ('set' === $edit['action']) {
                $row[$field] = $edit['value'];
            }
        }
        if (null !== $row['min_los'] && null !== $row['max_los'] && $row['min_los'] > $row['max_los']) {
            \AmeliaStay\Domain\RatePlan\Service\PricingEditValidation::fail('invalid_los');
        }
        return $row;
    }
    /**
     * Does any field request a change?
     *
     * @param array<string, array<string, mixed>> $patch Normalized patch.
     * @return bool
     */
    public static function changes(array $patch): bool
    {
        return array('keep') !== array_values(array_unique(array_column($patch, 'action')));
    }
}
