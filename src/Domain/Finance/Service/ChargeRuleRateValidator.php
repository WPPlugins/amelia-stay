<?php

/**
 * Validates charge rule rate fields and behavior combinations.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\ValueObject\ChargeKind;
use AmeliaStay\Domain\Finance\ValueObject\ChargeRuleBehaviour;
use AmeliaStay\Domain\Finance\ValueObject\ChargeType;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Keeps charge-rule validation centralized.
 */
final class ChargeRuleRateValidator
{
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Assert rate fields match the charge type.
     *
     * @param ChargeKind          $kind                  Charge kind.
     * @param ChargeType          $charge_type           Calculation type.
     * @param string|null         $rate_percent          Percentage rate.
     * @param int|null            $amount_cents          Flat amount.
     * @param int|null            $adult_amount_cents    Adult per-person amount.
     * @param int|null            $child_amount_cents    Child per-person amount.
     * @param bool                $applies_to_adults     Whether adults are charged.
     * @param bool                $applies_to_children   Whether children are charged.
     * @param ChargeRuleBehaviour $behaviour             Rule behavior.
     *
     * @throws FinanceException When invalid.
     */
    public static function assert_valid(ChargeKind $kind, ChargeType $charge_type, ?string $rate_percent, ?int $amount_cents, ?int $adult_amount_cents, ?int $child_amount_cents, bool $applies_to_adults, bool $applies_to_children, ChargeRuleBehaviour $behaviour): void
    {
        self::assert_behavior_valid($kind, $charge_type, $behaviour);
        if (ChargeType::PercentageOfAccommodation() === $charge_type) {
            self::assert_percentage_rule($rate_percent, $amount_cents, $adult_amount_cents, $child_amount_cents);
            return;
        }
        if (\in_array($charge_type, array(ChargeType::FlatPerPerson(), ChargeType::FlatPerPersonPerNight()), \true)) {
            self::assert_per_person_rule($rate_percent, $amount_cents, $adult_amount_cents, $child_amount_cents, $applies_to_adults, $applies_to_children);
            return;
        }
        self::assert_flat_rule($rate_percent, $amount_cents, $adult_amount_cents, $child_amount_cents);
    }
    /**
     * Assert behavior flags are valid for kind and type.
     *
     * @param ChargeKind          $kind      Charge kind.
     * @param ChargeType          $type      Calculation type.
     * @param ChargeRuleBehaviour $behaviour Rule behavior.
     *
     * @throws FinanceException When behavior is invalid.
     */
    private static function assert_behavior_valid(ChargeKind $kind, ChargeType $type, ChargeRuleBehaviour $behaviour): void
    {
        if (ChargeKind::Fee() === $kind && ($behaviour->is_inclusive || $behaviour->is_compound)) {
            throw self::invalid('Fees cannot be inclusive or compound.', 'kind');
        }
        if (ChargeType::PercentageOfAccommodation() !== $type && ($behaviour->is_inclusive || $behaviour->is_compound)) {
            throw self::invalid('Only percentage taxes can be inclusive or compound.', 'charge_type');
        }
    }
    /**
     * Assert percentage rate shape.
     *
     * @param string|null $rate_percent       Percentage rate.
     * @param int|null    $amount_cents       Flat amount.
     * @param int|null    $adult_amount_cents Adult amount.
     * @param int|null    $child_amount_cents Child amount.
     *
     * @throws FinanceException When rate shape is invalid.
     */
    private static function assert_percentage_rule(?string $rate_percent, ?int $amount_cents, ?int $adult_amount_cents, ?int $child_amount_cents): void
    {
        if (null === $rate_percent) {
            throw self::invalid('rate_percent is required for percentage charges.', 'rate_percent');
        }
        $r = (float) $rate_percent;
        if ($r <= 0.0 || $r > 100.0 || !\is_finite($r)) {
            throw self::invalid('Percentage charge rate must be greater than 0 and at most 100.', 'rate_percent');
        }
        if (null !== $amount_cents || null !== $adult_amount_cents || null !== $child_amount_cents) {
            throw self::invalid('Flat amount fields must be null for percentage charges.', 'amount_cents');
        }
    }
    /**
     * Assert per-person rate shape.
     *
     * @param string|null $rate_percent       Percentage rate.
     * @param int|null    $amount_cents       Flat amount.
     * @param int|null    $adult_amount_cents Adult amount.
     * @param int|null    $child_amount_cents Child amount.
     * @param bool        $applies_to_adults  Whether adults are charged.
     * @param bool        $applies_to_children Whether children are charged.
     *
     * @throws FinanceException When rate shape is invalid.
     */
    private static function assert_per_person_rule(?string $rate_percent, ?int $amount_cents, ?int $adult_amount_cents, ?int $child_amount_cents, bool $applies_to_adults, bool $applies_to_children): void
    {
        if (null !== $rate_percent || null !== $amount_cents) {
            throw self::invalid('Per-person charges use adult and child amount fields only.', 'amount_cents');
        }
        self::assert_money_bounds((int) $adult_amount_cents, 'adult_amount_cents');
        self::assert_money_bounds((int) $child_amount_cents, 'child_amount_cents');
        if (!$applies_to_adults && !$applies_to_children) {
            throw self::invalid('Per-person charges must apply to adults, children, or both.', 'applies_to_adults');
        }
    }
    /**
     * Assert flat rate shape.
     *
     * @param string|null $rate_percent       Percentage rate.
     * @param int|null    $amount_cents       Flat amount.
     * @param int|null    $adult_amount_cents Adult amount.
     * @param int|null    $child_amount_cents Child amount.
     *
     * @throws FinanceException When rate shape is invalid.
     */
    private static function assert_flat_rule(?string $rate_percent, ?int $amount_cents, ?int $adult_amount_cents, ?int $child_amount_cents): void
    {
        if (null !== $rate_percent) {
            throw self::invalid('rate_percent must be null for flat charges.', 'rate_percent');
        }
        if (null === $amount_cents) {
            throw self::invalid('amount_cents is required for flat charges.', 'amount_cents');
        }
        self::assert_money_bounds($amount_cents, 'amount_cents');
        if (null !== $adult_amount_cents || null !== $child_amount_cents) {
            throw self::invalid('Adult and child amount fields are only for per-person charges.', 'adult_amount_cents');
        }
    }
    /**
     * Assert amount is inside Money bounds.
     *
     * @param int    $amount_cents Amount in cents.
     * @param string $field        Field name.
     *
     * @throws FinanceException When amount is out of range.
     */
    private static function assert_money_bounds(int $amount_cents, string $field): void
    {
        if ($amount_cents < 0 || $amount_cents > Money::MAX_CENTS) {
            throw self::invalid('Charge amount is out of the allowed range.', \esc_html($field));
        }
    }
    /**
     * Build validation exception.
     *
     * @param string $message Error message.
     * @param string $field   Field name.
     */
    private static function invalid(string $message, string $field): FinanceException
    {
        return new FinanceException($message, 'ameliastay_finance_charge_invalid_rate', 422, array('field' => $field));
    }
}
