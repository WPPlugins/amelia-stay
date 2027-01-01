<?php

/**
 * Charges of a stored calculation for other guest counts on the same stay.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Entity\ChargeRule;
use AmeliaStay\Domain\Finance\ValueObject\ChargeBreakdownLine;
use AmeliaStay\Domain\Finance\ValueObject\ChargeCalculationResult;
use AmeliaStay\Domain\Finance\ValueObject\ChargeReplayData;
use AmeliaStay\Domain\Finance\ValueObject\ChargeReplayStay;
use AmeliaStay\Domain\Finance\ValueObject\ChargeType;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Repeats a stored calculation with new adult and child counts, without reading today's rules.
 *
 * Only the accommodation amount of each night is frozen. With replay data the stored rules are
 * rebuilt from the lines and their windows and run through {@see ChargeCalculator} again, so
 * per-person charges and every compound tax that depends on them are recalculated in their
 * original order and rounding, with allocation weights from the updated per-date ledger; all
 * other lines come out unchanged. A snapshot without replay data goes to
 * {@see StoredGuestChargeDelta}, which recalculates only what it can prove.
 */
final class GuestChargeReplay
{
    /** Error code when the new charges cannot be known exactly. */
    public const UNRECOVERABLE = 'ameliastay_finance_charge_replay_unrecoverable';
    /**
     * The calculator every booking price goes through.
     *
     * @var ChargeCalculator
     */
    private \AmeliaStay\Domain\Finance\Service\ChargeCalculator $calculator;
    /** Constructor. */
    public function __construct()
    {
        $this->calculator = new \AmeliaStay\Domain\Finance\Service\ChargeCalculator();
    }
    /**
     * Charges for new guest counts; the stored result itself when no line depends on guests.
     *
     * @param ChargeCalculationResult $stored   Stored calculation.
     * @param ChargeReplayStay        $stay     Stay and guest counts it was made for.
     * @param int                     $adults   New adults.
     * @param int                     $children New children.
     *
     * @throws FinanceException With {@see self::UNRECOVERABLE} when the outcome cannot be known exactly.
     */
    public function replay(ChargeCalculationResult $stored, ChargeReplayStay $stay, int $adults, int $children): ChargeCalculationResult
    {
        if (!self::depends_on_guests($stored)) {
            // A missing per-person line can make the remaining charges look guest-independent.
            \AmeliaStay\Domain\Finance\Service\StoredGuestChargeDelta::assert_totals($stored);
            return $stored;
        }
        return $this->with_calculator($stored, $stay, $adults, $children) ?? (new \AmeliaStay\Domain\Finance\Service\StoredGuestChargeDelta())->apply($stored, $stay, $adults, $children);
    }
    /**
     * Whether any line is charged per person.
     *
     * @param ChargeCalculationResult $result Calculation.
     */
    public static function depends_on_guests(ChargeCalculationResult $result): bool
    {
        foreach ($result->lines() as $line) {
            if (\AmeliaStay\Domain\Finance\Service\StoredGuestChargeDelta::is_per_person($line)) {
                return \true;
            }
        }
        return \false;
    }
    /**
     * Whether two calculations have the same totals and the same lines, figure for figure.
     *
     * @param ChargeCalculationResult $left  One calculation.
     * @param ChargeCalculationResult $right Other calculation.
     */
    public static function same_figures(ChargeCalculationResult $left, ChargeCalculationResult $right): bool
    {
        return self::figures($left) === self::figures($right);
    }
    /**
     * Comparable figures of a calculation.
     *
     * @param ChargeCalculationResult $result Calculation.
     * @return array<int|string,mixed>
     */
    private static function figures(ChargeCalculationResult $result): array
    {
        $figures = array('totals' => array($result->accommodation_subtotal()->amount_cents(), $result->exclusive_taxes_total()->amount_cents(), $result->inclusive_taxes_total()->amount_cents(), $result->fees_total()->amount_cents(), $result->grand_total()->amount_cents()));
        foreach ($result->lines() as $line) {
            $calculation = $line->calculation();
            \ksort($calculation);
            $figures[] = array($line->rule_id(), $line->rule_name(), $line->kind()->value(), $line->charge_type(), $line->is_inclusive(), $line->base_amount()->amount_cents(), $line->amount()->amount_cents(), $calculation);
        }
        return $figures;
    }
    /**
     * Repeat the calculation from its replay data; null when there is none or it does not give the
     * stored figures back for the stored guest counts.
     *
     * @param ChargeCalculationResult $stored   Stored calculation.
     * @param ChargeReplayStay        $stay     Stored stay.
     * @param int                     $adults   New adults.
     * @param int                     $children New children.
     */
    private function with_calculator(ChargeCalculationResult $stored, ChargeReplayStay $stay, int $adults, int $children): ?ChargeCalculationResult
    {
        $data = $stored->replay();
        if (null === $data || \count($data->rules) !== \count($stored->lines()) || $data->dates() !== $stay->dates() || $data->subtotal_cents() !== $stored->accommodation_subtotal()->amount_cents() || $data->currency !== $stored->accommodation_subtotal()->currency()->value()) {
            return null;
        }
        try {
            $rules = $this->rules($stored->lines(), $data, $stay->property_id);
            $before = $this->calculate($data, $rules, $stay, $stay->adults, $stay->children);
            if (!self::same_figures($before, $stored)) {
                return null;
            }
            return $this->calculate($data, $rules, $stay, $adults, $children);
        } catch (DomainException $exception) {
            unset($exception);
            return null;
        }
    }
    /**
     * Run the calculator on the frozen nights.
     *
     * @param ChargeReplayData       $data     Replay data.
     * @param array<int, ChargeRule> $rules    Rebuilt rules.
     * @param ChargeReplayStay       $stay     Stored stay.
     * @param int                    $adults   Adults.
     * @param int                    $children Children.
     */
    private function calculate(ChargeReplayData $data, array $rules, ChargeReplayStay $stay, int $adults, int $children): ChargeCalculationResult
    {
        return $this->calculator->calculate(Money::from_minor_units($data->subtotal_cents(), new CurrencyCode($data->currency)), $rules, \count($data->nights), $adults, $children, $stay->accommodation_type_id, $stay->check_in, $stay->check_out, $data->accommodation_nights());
    }
    /**
     * Rebuild the rules that produced the stored lines, in line order.
     *
     * Each line applied to this stay and type, so the rebuilt rule applies to every type and is
     * never exempt; its window and night cap come from the replay data.
     *
     * @param array<int, ChargeBreakdownLine> $lines       Stored lines.
     * @param ChargeReplayData                $data        Replay data.
     * @param int                             $property_id Property.
     * @return list<ChargeRule>
     *
     * @throws FinanceException When a line no longer forms a valid rule.
     */
    private function rules(array $lines, ChargeReplayData $data, int $property_id): array
    {
        $rules = array();
        foreach (\array_values($lines) as $index => $line) {
            $calculation = $line->calculation();
            $window = $data->rules[$index];
            $rules[] = ChargeRule::from_array(array('id' => $line->rule_id(), 'property_id' => $property_id, 'kind' => $line->kind()->value(), 'public_title' => $line->rule_name(), 'charge_type' => ChargeType::from_string($line->charge_type())->value(), 'rate_percent' => $calculation['rate_percent'] ?? null, 'percentage_base' => $calculation['percentage_base'] ?? null, 'amount_cents' => $calculation['unit_amount_cents'] ?? null, 'adult_amount_cents' => $calculation['adult_unit_amount_cents'] ?? null, 'child_amount_cents' => $calculation['child_unit_amount_cents'] ?? null, 'applies_to_adults' => (bool) ($calculation['applies_to_adults'] ?? \false), 'applies_to_children' => (bool) ($calculation['applies_to_children'] ?? \false), 'applies_to_all_accommodation_types' => \true, 'starts_at' => $window['starts_at'], 'ends_at' => $window['ends_at'], 'is_inclusive' => $line->is_inclusive(), 'is_compound' => (bool) ($calculation['is_compound'] ?? \false), 'sort_order' => $index, 'max_nights_charged' => $window['max_nights_charged'], 'is_active' => \true));
        }
        return $rules;
    }
}
