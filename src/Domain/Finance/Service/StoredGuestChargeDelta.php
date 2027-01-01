<?php

/**
 * Guest-count change of a stored calculation that has no replay data.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\ValueObject\ChargeBreakdownLine;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Finance\ValueObject\ChargeKind;
use AmeliaStay\Domain\Finance\ValueObject\ChargeReplayStay;
use AmeliaStay\Domain\Finance\ValueObject\ChargeType;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Recalculates only what the stored lines prove, with the calculator's own arithmetic.
 *
 * A per-person line is recalculated from its stored units, flags and charged nights after its
 * stored amount is shown to match the stored guest counts. A fee never enters the tax ledger, so it
 * changes nothing else. A per-person tax changes later compound taxes: one charged on every night
 * of the stay has the whole change of the earlier taxes added to its base; one charged on only some
 * nights depends on which nights carried the change, which the snapshot does not record, so the
 * outcome is unknowable and the edit is refused. Every other line is kept as stored.
 */
final class StoredGuestChargeDelta
{
    /**
     * Charges for new guest counts.
     *
     * @param ChargeCalculationResult $stored   Stored calculation without replay data.
     * @param ChargeReplayStay        $stay     Stored stay and guest counts.
     * @param int                     $adults   New adults.
     * @param int                     $children New children.
     *
     * @throws FinanceException When the stored figures do not prove the outcome.
     */
    public function apply(ChargeCalculationResult $stored, ChargeReplayStay $stay, int $adults, int $children): ChargeCalculationResult
    {
        self::assert_totals($stored);
        $currency = $stored->accommodation_subtotal()->currency();
        $nights = \count($stay->dates());
        $tax_delta = 0;
        $fee_delta = 0;
        $tax_moved = \false;
        $lines = array();
        foreach ($stored->lines() as $line) {
            $figures = array($line->base_amount()->amount_cents(), $line->amount()->amount_cents());
            if (self::is_per_person($line)) {
                self::assert(self::per_person($line, $stay->adults, $stay->children, $currency) === $figures[1]);
                $amount = self::per_person($line, $adults, $children, $currency);
                $figures = array($amount, $amount);
            } elseif ($tax_moved && self::is_compound($line)) {
                $figures = self::compound($line, $nights, $tax_delta, $currency);
            }
            $delta = $figures[1] - $line->amount()->amount_cents();
            if (ChargeKind::Fee() === $line->kind()) {
                $fee_delta += $delta;
            } elseif (!$line->is_inclusive()) {
                $tax_delta += $delta;
                $tax_moved = $tax_moved || 0 !== $delta;
            }
            $lines[] = new ChargeBreakdownLine($line->rule_id(), $line->rule_name(), $line->kind(), $line->charge_type(), $line->is_inclusive(), Money::from_minor_units($figures[0], $currency), Money::from_minor_units($figures[1], $currency), $line->calculation());
        }
        $exclusive = Money::from_minor_units($stored->exclusive_taxes_total()->amount_cents() + $tax_delta, $currency);
        $fees = Money::from_minor_units($stored->fees_total()->amount_cents() + $fee_delta, $currency);
        return new ChargeCalculationResult($stored->accommodation_subtotal(), $exclusive, $stored->inclusive_taxes_total(), $fees, $stored->accommodation_subtotal()->add($exclusive)->add($fees), $lines);
    }
    /**
     * Whether a line is charged per person.
     *
     * @param ChargeBreakdownLine $line Line.
     */
    public static function is_per_person(ChargeBreakdownLine $line): bool
    {
        return \in_array($line->charge_type(), array(ChargeType::FlatPerPerson()->value, ChargeType::FlatPerPersonPerNight()->value), \true);
    }
    /**
     * Whether a line is an exclusive compound percentage tax, whose base holds earlier taxes.
     *
     * @param ChargeBreakdownLine $line Line.
     */
    private static function is_compound(ChargeBreakdownLine $line): bool
    {
        return ChargeType::PercentageOfAccommodation()->value === $line->charge_type() && !$line->is_inclusive() && \true === ($line->calculation()['is_compound'] ?? null);
    }
    /**
     * Per-person amount of a line for some guest counts, rounded as the calculator rounds it.
     *
     * @param ChargeBreakdownLine $line     Per-person line.
     * @param int                 $adults   Adults.
     * @param int                 $children Children.
     * @param CurrencyCode        $currency Currency.
     *
     * @throws FinanceException When the line lacks its units, flags or charged nights.
     */
    private static function per_person(ChargeBreakdownLine $line, int $adults, int $children, CurrencyCode $currency): int
    {
        $data = $line->calculation();
        $units = array($data['adult_unit_amount_cents'] ?? null, $data['child_unit_amount_cents'] ?? null);
        $flags = array($data['applies_to_adults'] ?? null, $data['applies_to_children'] ?? null);
        $nights = $data['charged_nights'] ?? null;
        self::assert(array('integer', 'integer', 'boolean', 'boolean', 'integer') === \array_map('gettype', array($units[0], $units[1], $flags[0], $flags[1], $nights)) && $nights >= 1);
        $nights = ChargeType::FlatPerPerson()->value === $line->charge_type() ? 1 : (int) $nights;
        return CurrencyMinorUnits::round(\AmeliaStay\Domain\Finance\Service\ChargeAmounts::per_person($flags[0] ? (int) $units[0] : 0, $flags[1] ? (int) $units[1] : 0, $nights, $adults, $children), $currency->value());
    }
    /**
     * Base and amount of a compound tax charged on every night, after earlier taxes moved.
     *
     * @param ChargeBreakdownLine $line      Compound line.
     * @param int                 $nights    Stay nights.
     * @param int                 $tax_delta Change of all earlier exclusive taxes.
     * @param CurrencyCode        $currency  Currency.
     * @return array{int,int}
     *
     * @throws FinanceException When the tax covers only part of the stay or its stored figures do not match.
     */
    private static function compound(ChargeBreakdownLine $line, int $nights, int $tax_delta, CurrencyCode $currency): array
    {
        $data = $line->calculation();
        $rate = $data['rate_percent'] ?? null;
        self::assert(\is_string($rate) && ($data['charged_nights'] ?? null) === $nights);
        $base = $line->base_amount()->amount_cents();
        self::assert(\AmeliaStay\Domain\Finance\Service\ChargeAmounts::exclusive_percentage($base, (string) $rate, $currency->value()) === $line->amount()->amount_cents());
        $base += $tax_delta;
        return array($base, \AmeliaStay\Domain\Finance\Service\ChargeAmounts::exclusive_percentage($base, (string) $rate, $currency->value()));
    }
    /**
     * The stored totals must be the sums of the stored lines.
     *
     * @param ChargeCalculationResult $stored Stored calculation.
     *
     * @throws FinanceException When they are not.
     */
    public static function assert_totals(ChargeCalculationResult $stored): void
    {
        $sums = array('tax' => 0, 'inclusive' => 0, 'fee' => 0);
        foreach ($stored->lines() as $line) {
            $key = ChargeKind::Fee() === $line->kind() ? 'fee' : ($line->is_inclusive() ? 'inclusive' : 'tax');
            $sums[$key] += $line->amount()->amount_cents();
        }
        $subtotal = $stored->accommodation_subtotal()->amount_cents();
        self::assert($sums['tax'] === $stored->exclusive_taxes_total()->amount_cents() && $sums['inclusive'] === $stored->inclusive_taxes_total()->amount_cents() && $sums['fee'] === $stored->fees_total()->amount_cents() && $subtotal + $sums['tax'] + $sums['fee'] === $stored->grand_total()->amount_cents());
    }
    /**
     * Refuse when a fact the outcome needs is missing.
     *
     * @param bool $known Whether the fact is known.
     *
     * @throws FinanceException When it is not.
     */
    private static function assert(bool $known): void
    {
        if (!$known) {
            $unknown = new FinanceException('The stored charges cannot be recalculated exactly for the new guest counts.', \AmeliaStay\Domain\Finance\Service\GuestChargeReplay::UNRECOVERABLE, 422);
            throw $unknown;
        }
    }
}
