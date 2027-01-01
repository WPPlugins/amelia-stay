<?php

/**
 * Private inputs that let a stored charge calculation be repeated for other guest counts.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Versioned section of a booking charge snapshot that is never part of a public response.
 *
 * The stored lines carry each rule's amounts, flags, percentage base, compound flag and order. This
 * adds what they lack: the accommodation amount of every hotel night after the length-of-stay
 * discount and the coupon, in minor units and date order, the currency, the calculation mode and,
 * for each line in order, the effective window and night cap of its rule. Together they are every
 * input {@see \AmeliaStay\Domain\Finance\Service\ChargeCalculator} reads for a stay whose dates and
 * accommodation type are unchanged, so the calculation can be repeated with other guest counts.
 */
final class ChargeReplayData
{
    /**
     * @var string
     * @readonly
     */
    public string $currency;
    /**
     * @var array
     * @readonly
     */
    public array $nights;
    /**
     * @var array
     * @readonly
     */
    public array $rules;
    /** Calculation version written by this release. */
    public const VERSION = 1;
    /** Charges calculated per hotel night ({@see \AmeliaStay\Domain\Finance\Service\DateScopedChargeCalculator}). */
    public const MODE_DATED = 'dated';
    /**
     * Constructor.
     *
     * @param string $currency ISO 4217 currency.
     * @param array  $nights   Accommodation amount by hotel date, ascending, in minor units.
     * @param array  $rules    Effective window and night cap of each line's rule, in line order.
     *
     * @phpstan-param array<string,int> $nights
     * @phpstan-param list<array{starts_at:string|null,ends_at:string|null,max_nights_charged:int|null}> $rules
     */
    public function __construct(string $currency, array $nights, array $rules)
    {
        $this->currency = $currency;
        $this->nights = $nights;
        $this->rules = $rules;
    }
    /**
     * Snapshot shape.
     *
     * @return array{version:int,mode:string,currency:string,nights:list<array{date:string,amount_cents:int}>,rules:list<array{starts_at:string|null,ends_at:string|null,max_nights_charged:int|null}>}
     */
    public function to_array(): array
    {
        $nights = array();
        foreach ($this->nights as $date => $amount) {
            $nights[] = array('date' => (string) $date, 'amount_cents' => $amount);
        }
        return array('version' => self::VERSION, 'mode' => self::MODE_DATED, 'currency' => $this->currency, 'nights' => $nights, 'rules' => $this->rules);
    }
    /**
     * Read a stored section; anything this version cannot replay exactly gives null.
     *
     * @param mixed $data Decoded `replay` section.
     */
    public static function from_array($data): ?self
    {
        if (!\is_array($data) || self::VERSION !== ($data['version'] ?? null) || self::MODE_DATED !== ($data['mode'] ?? null) || !\is_string($data['currency'] ?? null) || 1 !== \preg_match('/^[A-Z]{3}$/D', $data['currency'])) {
            return null;
        }
        $nights = self::nights_from_array($data['nights'] ?? null);
        $rules = self::rules_from_array($data['rules'] ?? null);
        return null === $nights || null === $rules ? null : new self($data['currency'], $nights, $rules);
    }
    /**
     * Hotel nights for the calculator.
     *
     * @return list<AccommodationNight>
     */
    public function accommodation_nights(): array
    {
        $currency = new CurrencyCode($this->currency);
        $nights = array();
        foreach ($this->nights as $date => $amount) {
            $nights[] = new \AmeliaStay\Domain\Finance\ValueObject\AccommodationNight((string) $date, Money::from_minor_units($amount, $currency));
        }
        return $nights;
    }
    /** Accommodation subtotal the nights add up to. */
    public function subtotal_cents(): int
    {
        return (int) \array_sum($this->nights);
    }
    /**
     * Hotel dates in order.
     *
     * @return list<string>
     */
    public function dates(): array
    {
        return \array_map('strval', \array_keys($this->nights));
    }
    /**
     * Validate the stored nights: unique ascending dates with non-negative amounts.
     *
     * @param mixed $rows Stored rows.
     * @return array<string,int>|null
     */
    private static function nights_from_array($rows): ?array
    {
        if (!self::is_list($rows) || array() === $rows) {
            return null;
        }
        $nights = array();
        $last = '';
        foreach ($rows as $row) {
            $night = self::night($row);
            if (null === $night || $night[0] <= $last) {
                return null;
            }
            $nights[$night[0]] = $night[1];
            $last = $night[0];
        }
        return $nights;
    }
    /**
     * One stored night.
     *
     * @param mixed $row Stored row.
     * @return array{string,int}|null
     */
    private static function night($row): ?array
    {
        $date = \is_array($row) ? $row['date'] ?? null : null;
        $amount = \is_array($row) ? $row['amount_cents'] ?? null : null;
        return self::is_date($date) && \is_int($amount) && $amount >= 0 ? array($date, $amount) : null;
    }
    /**
     * Validate the stored rule windows.
     *
     * @param mixed $rows Stored rows.
     * @return list<array{starts_at:string|null,ends_at:string|null,max_nights_charged:int|null}>|null
     */
    private static function rules_from_array($rows): ?array
    {
        if (!self::is_list($rows)) {
            return null;
        }
        $rules = array();
        foreach ($rows as $row) {
            $rule = \is_array($row) ? self::rule($row) : null;
            if (null === $rule) {
                return null;
            }
            $rules[] = $rule;
        }
        return $rules;
    }
    /**
     * One stored rule window.
     *
     * @param array<mixed> $row Stored row.
     * @return array{starts_at:string|null,ends_at:string|null,max_nights_charged:int|null}|null
     */
    private static function rule(array $row): ?array
    {
        $rule = array('starts_at' => $row['starts_at'] ?? null, 'ends_at' => $row['ends_at'] ?? null, 'max_nights_charged' => $row['max_nights_charged'] ?? null);
        $cap = $rule['max_nights_charged'];
        $ok = (null === $rule['starts_at'] || self::is_date($rule['starts_at'])) && (null === $rule['ends_at'] || self::is_date($rule['ends_at'])) && (null === $cap || \is_int($cap) && $cap >= 1);
        return $ok ? $rule : null;
    }
    /**
     * Whether a value is a list.
     *
     * @param mixed $rows Value.
     * @phpstan-assert-if-true list<mixed> $rows
     */
    private static function is_list($rows): bool
    {
        return \is_array($rows) && \array_values($rows) === $rows;
    }
    /**
     * Whether a value is a `Y-m-d` date string.
     *
     * @param mixed $value Value.
     * @phpstan-assert-if-true string $value
     */
    private static function is_date($value): bool
    {
        return \is_string($value) && 1 === \preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value);
    }
}
