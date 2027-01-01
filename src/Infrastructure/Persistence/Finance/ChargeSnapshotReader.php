<?php

/**
 * Reads a stored booking charge snapshot back into a calculation result.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Finance;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\ValueObject\ChargeBreakdownLine;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Finance\ValueObject\ChargeKind;
use AmeliaStay\Domain\Finance\ValueObject\ChargeReplayData;
use AmeliaStay\Domain\Finance\ValueObject\ChargeType;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Strict reader: any field it cannot read exactly makes the whole snapshot unreadable, so a
 * partial or guessed breakdown never feeds a new price.
 */
final class ChargeSnapshotReader
{
    /** Snapshot totals, by key. */
    private const TOTALS = array('accommodation_subtotal', 'exclusive_taxes_total', 'inclusive_taxes_total', 'fees_total', 'grand_total');
    /**
     * Calculation metadata keys a line may carry, with the PHP types each accepts.
     *
     * @var array<string,list<string>>
     */
    private const CALCULATION = array('rate_percent' => array('string', 'NULL'), 'unit_amount_cents' => array('integer', 'NULL'), 'adult_unit_amount_cents' => array('integer', 'NULL'), 'child_unit_amount_cents' => array('integer', 'NULL'), 'applies_to_adults' => array('boolean'), 'applies_to_children' => array('boolean'), 'charged_nights' => array('integer'), 'percentage_base' => array('string'), 'is_compound' => array('boolean'));
    /**
     * Read a snapshot.
     *
     * @param string|null $snapshot Stored JSON.
     * @param string      $currency Booking currency.
     */
    public static function read(?string $snapshot, string $currency): ?ChargeCalculationResult
    {
        $decoded = null === $snapshot || '' === $snapshot ? null : \json_decode($snapshot, \true);
        if (!\is_array($decoded) || !\is_array($decoded['lines'] ?? null) || 1 !== \preg_match('/^[A-Z]{3}$/D', $currency)) {
            return null;
        }
        $code = new CurrencyCode($currency);
        $totals = self::totals($decoded, $code);
        $lines = self::lines($decoded['lines'], $code);
        $replay = self::replay($decoded, $currency);
        if (null === $totals || null === $lines || \false === $replay) {
            return null;
        }
        return new ChargeCalculationResult($totals['accommodation_subtotal'], $totals['exclusive_taxes_total'], $totals['inclusive_taxes_total'], $totals['fees_total'], $totals['grand_total'], $lines, $replay);
    }
    /**
     * Read every snapshot total, or none.
     *
     * @param array<mixed> $decoded  Decoded snapshot.
     * @param CurrencyCode $currency Currency.
     * @return array<string,Money>|null
     */
    private static function totals(array $decoded, CurrencyCode $currency): ?array
    {
        $totals = array();
        foreach (self::TOTALS as $key) {
            $cents = self::cents($decoded[$key] ?? null);
            if (null === $cents) {
                return null;
            }
            $totals[$key] = Money::from_minor_units($cents, $currency);
        }
        return $totals;
    }
    /**
     * The private replay section: null when absent, false when present but unreadable.
     *
     * @param array<mixed> $decoded  Decoded snapshot.
     * @param string       $currency Booking currency.
     * @return ChargeReplayData|false|null
     */
    private static function replay(array $decoded, string $currency)
    {
        if (!\array_key_exists('replay', $decoded)) {
            return null;
        }
        $data = ChargeReplayData::from_array($decoded['replay']);
        return null !== $data && $data->currency === $currency ? $data : \false;
    }
    /**
     * Read every line, or none.
     *
     * @param array<mixed> $rows     Stored lines.
     * @param CurrencyCode $currency Currency.
     * @return list<ChargeBreakdownLine>|null
     */
    private static function lines(array $rows, CurrencyCode $currency): ?array
    {
        $lines = array();
        foreach ($rows as $row) {
            $line = \is_array($row) ? self::line($row, $currency) : null;
            if (null === $line) {
                return null;
            }
            $lines[] = $line;
        }
        return $lines;
    }
    /**
     * Read one line.
     *
     * @param array<mixed> $row      Stored line.
     * @param CurrencyCode $currency Currency.
     */
    private static function line(array $row, CurrencyCode $currency): ?ChargeBreakdownLine
    {
        $identity = self::identity($row);
        $base = self::cents($row['base_amount'] ?? null);
        $amount = self::cents($row['charge_amount'] ?? null);
        $calculation = self::calculation($row);
        if (null === $identity || null === $base || null === $amount || null === $calculation) {
            return null;
        }
        return new ChargeBreakdownLine($identity['rule_id'], $identity['rule_name'], $identity['kind'], $identity['charge_type']->value, $identity['is_inclusive'], Money::from_minor_units($base, $currency), Money::from_minor_units($amount, $currency), $calculation);
    }
    /**
     * Rule id, name, kind, charge type and inclusive flag of a line.
     *
     * @param array<mixed> $row Stored line.
     * @return array{rule_id:int,rule_name:string,kind:ChargeKind,charge_type:ChargeType,is_inclusive:bool}|null
     */
    private static function identity(array $row): ?array
    {
        $rule_id = $row['rule_id'] ?? null;
        $name = $row['rule_name'] ?? null;
        $inclusive = $row['is_inclusive'] ?? null;
        $kind = ChargeKind::tryFrom(\is_string($row['kind'] ?? null) ? $row['kind'] : '');
        $type = ChargeType::tryFrom(\is_string($row['charge_type'] ?? null) ? $row['charge_type'] : '');
        if (!\is_int($rule_id) || $rule_id < 0 || !\is_string($name) || !\is_bool($inclusive) || null === $kind || null === $type) {
            return null;
        }
        return array('rule_id' => $rule_id, 'rule_name' => $name, 'kind' => $kind, 'charge_type' => $type, 'is_inclusive' => $inclusive);
    }
    /**
     * Calculation metadata the line carries; a key with an unexpected type makes it unreadable.
     *
     * @param array<mixed> $row Stored line.
     * @return array<string,mixed>|null
     */
    private static function calculation(array $row): ?array
    {
        $calculation = array();
        foreach (self::CALCULATION as $key => $types) {
            if (!\array_key_exists($key, $row)) {
                continue;
            }
            if (!\in_array(\gettype($row[$key]), $types, \true)) {
                return null;
            }
            $calculation[$key] = $row[$key];
        }
        return $calculation;
    }
    /**
     * Hundredths of a stored decimal string such as "600.00".
     *
     * @param mixed $value Stored value.
     */
    private static function cents($value): ?int
    {
        if (!\is_string($value) || 1 !== \preg_match('/^(\d{1,8})\.(\d{2})$/D', $value, $parts)) {
            return null;
        }
        return (int) $parts[1] * 100 + (int) $parts[2];
    }
}
