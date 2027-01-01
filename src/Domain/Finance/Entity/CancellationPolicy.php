<?php

/**
 * Cancellation policy aggregate: deposit rules and ordered penalty rules.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Finance\Service\CancellationPenaltyCalculator;
use AmeliaStay\Domain\Finance\ValueObject\CancellationBasis;
use AmeliaStay\Domain\Finance\ValueObject\CancellationRule;
use AmeliaStay\Domain\Finance\ValueObject\DepositType;
use AmeliaStay\Domain\Finance\ValueObject\RefundResult;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Pure domain aggregate. Rules are kept sorted descending by days_before_checkin.
 */
final class CancellationPolicy
{
    /**
     * Primary key when persisted.
     *
     * @var EntityId|null
     */
    private ?EntityId $id;
    /**
     * Owning property.
     *
     * @var EntityId
     */
    private EntityId $property_id;
    /**
     * Display name.
     *
     * @var string
     */
    private string $name;
    /**
     * Deposit collection mode.
     *
     * @var DepositType
     */
    private DepositType $deposit_type;
    /**
     * Decimal string: percentage 0–100 for PERCENTAGE; otherwise normalized 0.
     *
     * @var string
     */
    private string $deposit_value;
    /**
     * Days before check-in to charge balance; null = pay at property.
     *
     * @var int|null
     */
    private ?int $balance_due_days_before;
    /**
     * Ordered rules (DESC by days_before_checkin).
     *
     * @var array<int, CancellationRule>
     */
    private array $rules;
    /**
     * Whether this is the property's default booking policy (read model; persisted only via set_default).
     *
     * @var bool
     */
    private bool $is_default = \false;
    /**
     * Constructor.
     *
     * @param EntityId|null $id                       Primary key.
     * @param EntityId      $property_id              Property.
     * @param string        $name                     Name.
     * @param DepositType   $deposit_type             Deposit mode.
     * @param string        $deposit_value            Decimal string.
     * @param int|null      $balance_due_days_before Balance due offset.
     * @param array         $rules                    CancellationRule instances (sorted DESC internally).
     *
     * @throws FinanceException When invalid.
     */
    public function __construct(?EntityId $id, EntityId $property_id, string $name, DepositType $deposit_type, string $deposit_value, ?int $balance_due_days_before, array $rules)
    {
        $name = \trim($name);
        if ('' === $name) {
            throw new FinanceException('Policy name is required.', 'ameliastay_finance_invalid_field', 422, array('field' => 'name'));
        }
        if (array() === $rules) {
            throw new FinanceException('At least one cancellation rule is required.', 'ameliastay_finance_rules_required', 422, array('field' => 'rules'));
        }
        if (null !== $balance_due_days_before && $balance_due_days_before < 0) {
            throw new FinanceException('balance_due_days_before must be null or non-negative.', 'ameliastay_finance_invalid_field', 422, array('field' => 'balance_due_days_before'));
        }
        self::assert_deposit_value($deposit_type, $deposit_value);
        self::assert_unique_rule_days($rules);
        $this->id = $id;
        $this->property_id = $property_id;
        $this->name = $name;
        $this->deposit_type = $deposit_type;
        $this->deposit_value = $deposit_value;
        $this->balance_due_days_before = $balance_due_days_before;
        $this->rules = self::sorted_rules_desc($rules);
    }
    /**
     * API list/detail row.
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        $rules = array();
        foreach ($this->rules as $r) {
            $rules[] = $r->to_array();
        }
        return array('id' => null !== $this->id ? $this->id->to_int() : null, 'property_id' => $this->property_id->to_int(), 'name' => $this->name, 'deposit_type' => $this->deposit_type->value(), 'deposit_value' => $this->deposit_value, 'balance_due_days_before' => $this->balance_due_days_before, 'is_default' => $this->is_default, 'rules' => $rules);
    }
    /**
     * Copy carrying the persisted default flag (repository hydration only).
     *
     * @param bool $is_default Whether the policy is the property default.
     */
    public function with_default_flag(bool $is_default): self
    {
        $copy = clone $this;
        $copy->is_default = $is_default;
        return $copy;
    }
    /**
     * Whether this is the property's default booking policy.
     */
    public function is_default(): bool
    {
        return $this->is_default;
    }
    /**
     * Persisted id, or null for an unsaved aggregate.
     */
    public function id(): ?EntityId
    {
        return $this->id;
    }
    /**
     * Display name.
     */
    public function name(): string
    {
        return $this->name;
    }
    /**
     * Amount due at booking, including taxes and fees except for the first-night rate.
     *
     * @param CancellationBasis $basis Booking amounts.
     */
    public function calculate_deposit(CancellationBasis $basis): Money
    {
        $currency = $basis->currency();
        $total = $basis->grand_total()->amount_cents();
        switch ($this->deposit_type) {
            case DepositType::None():
                $cents = 0;
                break;
            case DepositType::FirstNight():
                $cents = \min($basis->first_night()->amount_cents(), $total);
                break;
            case DepositType::FullPrepayment():
                $cents = $total;
                break;
            case DepositType::Percentage():
                $cents = \min(CancellationPenaltyCalculator::percentage_of($total, self::deposit_percentage_scaled($this->deposit_value), CurrencyMinorUnits::step($currency->value())), $total);
                break;
        }
        return Money::from_minor_units($cents, $currency);
    }
    /**
     * Settlement for a cancellation made a number of whole days before check-in.
     *
     * The penalty is owed from the booking (not retained from what was paid):
     * refund = max(0, paid − penalty), amount due = max(0, penalty − paid).
     *
     * @param CancellationBasis $basis               Booking amounts frozen at booking time.
     * @param Money             $paid_amount         Net amount the guest has paid.
     * @param int               $days_before_checkin Whole days before check-in (0 on/after check-in day).
     *
     * @throws FinanceException When currencies differ.
     */
    public function calculate_settlement(CancellationBasis $basis, Money $paid_amount, int $days_before_checkin): RefundResult
    {
        $days = \max(0, $days_before_checkin);
        return $this->settle($basis, $paid_amount, $days, \sprintf('Cancelled %d day(s) before check-in', $days));
    }
    /**
     * No-show settlement: the rule that applies at 0 days before check-in.
     *
     * @param CancellationBasis $basis       Booking amounts frozen at booking time.
     * @param Money             $paid_amount Net amount the guest has paid.
     *
     * @throws FinanceException When currencies differ.
     */
    public function calculate_no_show(CancellationBasis $basis, Money $paid_amount): RefundResult
    {
        return $this->settle($basis, $paid_amount, 0, 'No-show');
    }
    /**
     * Shared settlement math.
     *
     * @param CancellationBasis $basis       Booking amounts.
     * @param Money             $paid_amount Net paid amount.
     * @param int               $days        Days before check-in.
     * @param string            $context     Explanation prefix.
     *
     * @throws FinanceException When currencies differ.
     */
    private function settle(CancellationBasis $basis, Money $paid_amount, int $days, string $context): RefundResult
    {
        if (!$paid_amount->currency()->equals($basis->currency())) {
            throw new FinanceException('Currency mismatch in finance calculation.', 'ameliastay_finance_invalid_field', 422, array('field' => 'currency'));
        }
        $rule = $this->match_rule($days);
        return RefundResult::for_penalty($paid_amount, CancellationPenaltyCalculator::penalty_cents($rule, $basis), $basis, $rule, $context);
    }
    /**
     * Sort rules by days_before_checkin descending.
     *
     * @param array $rules CancellationRule instances.
     *
     * @return array<int, CancellationRule>
     */
    private static function sorted_rules_desc(array $rules): array
    {
        \usort($rules, static function (CancellationRule $a, CancellationRule $b): int {
            return $b->days_before_checkin() <=> $a->days_before_checkin();
        });
        return $rules;
    }
    /**
     * First matching rule for days_before, else lowest-threshold rule (last in DESC list).
     *
     * @param int $days_before_checkin Days remaining before check-in.
     */
    private function match_rule(int $days_before_checkin): CancellationRule
    {
        foreach ($this->rules as $rule) {
            if ($days_before_checkin >= $rule->days_before_checkin()) {
                return $rule;
            }
        }
        $last = $this->rules[\count($this->rules) - 1];
        return $last;
    }
    /**
     * Reject two rules with the same days_before_checkin threshold.
     *
     * @param array $rules CancellationRule instances in input order.
     *
     * @throws FinanceException When a threshold repeats; field points at the duplicate row.
     */
    private static function assert_unique_rule_days(array $rules): void
    {
        $seen = array();
        foreach (\array_values($rules) as $index => $rule) {
            $days = $rule->days_before_checkin();
            if (isset($seen[$days])) {
                throw new FinanceException('Each cancellation rule must use a different days_before_checkin value.', 'ameliastay_finance_duplicate_rule_days', 422, array('field' => 'rules.' . (int) $index . '.days_before_checkin', 'days_before_checkin' => (int) $days));
            }
            $seen[$days] = \true;
        }
    }
    /**
     * Validate deposit_value for the selected deposit type.
     *
     * @param DepositType $deposit_type  Type.
     * @param string      $deposit_value Decimal string.
     *
     * @throws FinanceException When percentage deposit is out of range or non-numeric.
     */
    private static function assert_deposit_value(DepositType $deposit_type, string $deposit_value): void
    {
        if (DepositType::Percentage() !== $deposit_type) {
            return;
        }
        if (!\is_numeric(\trim($deposit_value))) {
            throw new FinanceException('Deposit percentage must be numeric.', 'ameliastay_finance_invalid_field', 422, array('field' => 'deposit_value'));
        }
        $pct = (float) $deposit_value;
        if ($pct <= 0.0 || $pct >= 100.0) {
            throw new FinanceException('Deposit percentage must be greater than 0 and less than 100.', 'ameliastay_finance_invalid_field', 422, array('field' => 'deposit_value'));
        }
    }
    /**
     * Deposit percentage in ten-thousandths (validated above 0 and below 100).
     *
     * @param string $deposit_value Decimal string.
     */
    private static function deposit_percentage_scaled(string $deposit_value): int
    {
        return (int) \round((float) $deposit_value * CancellationRule::VALUE_SCALE);
    }
}
