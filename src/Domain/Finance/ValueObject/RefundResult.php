<?php

/**
 * Outcome of a cancellation or no-show settlement calculation.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Shared\ValueObject\Money;
/**
 * Penalty owed, refund, amount still due and amount retained, all in the paid currency.
 *
 * Refund = max(0, paid − penalty); amount due = max(0, penalty − paid); retained = min(paid, penalty).
 */
final class RefundResult
{
    /**
     * Net amount the guest has paid.
     *
     * @var Money
     */
    private Money $paid_amount;
    /**
     * Pre-tax booking total the penalty was calculated from (null when no basis is known).
     *
     * @var Money|null
     */
    private ?Money $booking_total;
    /**
     * Penalty owed by the guest.
     *
     * @var Money
     */
    private Money $penalty_amount;
    /**
     * Amount returned to the guest.
     *
     * @var Money
     */
    private Money $refund_amount;
    /**
     * Penalty not covered by what was paid.
     *
     * @var Money
     */
    private Money $amount_due;
    /**
     * Part of the paid amount kept as the penalty.
     *
     * @var Money
     */
    private Money $retained_amount;
    /**
     * Rule that determined the penalty (null when waived or no policy applied).
     *
     * @var CancellationRule|null
     */
    private ?\AmeliaStay\Domain\Finance\ValueObject\CancellationRule $rule_matched;
    /**
     * Whether an admin waived the fee.
     *
     * @var bool
     */
    private bool $waived;
    /**
     * Human-readable summary for UI / email (English; translate at boundary).
     *
     * @var string
     */
    private string $explanation;
    /**
     * Constructor.
     *
     * @param Money                 $paid_amount   Net paid amount.
     * @param Money                 $penalty       Penalty owed.
     * @param Money|null            $booking_total Penalty basis total.
     * @param CancellationRule|null $rule_matched  Matched rule.
     * @param bool                  $waived        Fee waived.
     * @param string                $explanation   Summary text.
     *
     * @throws FinanceException When currencies differ.
     */
    private function __construct(Money $paid_amount, Money $penalty, ?Money $booking_total, ?\AmeliaStay\Domain\Finance\ValueObject\CancellationRule $rule_matched, bool $waived, string $explanation)
    {
        $currency = $paid_amount->currency();
        if (!$currency->equals($penalty->currency()) || null !== $booking_total && !$currency->equals($booking_total->currency())) {
            throw new FinanceException('Currency mismatch in finance calculation.', 'ameliastay_finance_invalid_field', 422, array('field' => 'currency'));
        }
        $paid_cents = $paid_amount->amount_cents();
        $penalty_cents = $penalty->amount_cents();
        $this->paid_amount = $paid_amount;
        $this->booking_total = $booking_total;
        $this->penalty_amount = $penalty;
        $this->refund_amount = Money::from_minor_units(\max(0, $paid_cents - $penalty_cents), $currency);
        $this->amount_due = Money::from_minor_units(\max(0, $penalty_cents - $paid_cents), $currency);
        $this->retained_amount = Money::from_minor_units(\min($paid_cents, $penalty_cents), $currency);
        $this->rule_matched = $rule_matched;
        $this->waived = $waived;
        $this->explanation = $explanation;
    }
    /**
     * Settlement for a penalty calculated from a matched policy rule.
     *
     * @param Money             $paid_amount   Net paid amount.
     * @param int               $penalty_cents Penalty owed (minor units).
     * @param CancellationBasis $basis         Penalty basis.
     * @param CancellationRule  $rule          Matched rule.
     * @param string            $context       Explanation prefix (e.g. "Cancelled 2 day(s) before check-in").
     *
     * @throws FinanceException When currencies differ.
     */
    public static function for_penalty(Money $paid_amount, int $penalty_cents, \AmeliaStay\Domain\Finance\ValueObject\CancellationBasis $basis, \AmeliaStay\Domain\Finance\ValueObject\CancellationRule $rule, string $context): self
    {
        $result = new self($paid_amount, Money::from_minor_units($penalty_cents, $basis->currency()), $basis->booking_total(), $rule, \false, '');
        $result->explanation = \sprintf('%s; %s penalty applied. Penalty %s; refund %s; amount due %s.', $context, $rule->penalty_type()->value(), self::format($result->penalty_amount), self::format($result->refund_amount), self::format($result->amount_due));
        return $result;
    }
    /**
     * Settlement without a penalty: full refund of the paid amount, nothing due.
     *
     * @param Money      $paid_amount   Net paid amount.
     * @param Money|null $booking_total Penalty basis total when known.
     * @param bool       $waived        True when an admin explicitly waived the fee.
     * @param string     $explanation   Human-readable summary.
     *
     * @throws FinanceException When currencies differ.
     */
    public static function without_penalty(Money $paid_amount, ?Money $booking_total, bool $waived, string $explanation): self
    {
        return new self($paid_amount, Money::from_minor_units(0, $paid_amount->currency()), $booking_total, null, $waived, $explanation);
    }
    /**
     * Net paid amount.
     */
    public function paid_amount(): Money
    {
        return $this->paid_amount;
    }
    /**
     * Penalty basis total, when known.
     */
    public function booking_total(): ?Money
    {
        return $this->booking_total;
    }
    /**
     * Penalty owed.
     */
    public function penalty_amount(): Money
    {
        return $this->penalty_amount;
    }
    /**
     * Refund to the guest.
     */
    public function refund_amount(): Money
    {
        return $this->refund_amount;
    }
    /**
     * Penalty still owed after what was paid.
     */
    public function amount_due(): Money
    {
        return $this->amount_due;
    }
    /**
     * Paid amount kept as the penalty.
     */
    public function retained_amount(): Money
    {
        return $this->retained_amount;
    }
    /**
     * Matched rule, or null when no rule applied.
     */
    public function rule_matched(): ?\AmeliaStay\Domain\Finance\ValueObject\CancellationRule
    {
        return $this->rule_matched;
    }
    /**
     * Whether the fee was waived by an admin.
     */
    public function is_waived(): bool
    {
        return $this->waived;
    }
    /**
     * Explanation string.
     */
    public function explanation(): string
    {
        return $this->explanation;
    }
    /**
     * REST / audit JSON shape (integer minor units).
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        return array('matched_rule' => null !== $this->rule_matched ? $this->rule_matched->to_array() : null, 'penalty_cents' => $this->penalty_amount->amount_cents(), 'refund_cents' => $this->refund_amount->amount_cents(), 'amount_due_cents' => $this->amount_due->amount_cents(), 'retained_cents' => $this->retained_amount->amount_cents(), 'paid_amount_cents' => $this->paid_amount->amount_cents(), 'booking_total_cents' => null !== $this->booking_total ? $this->booking_total->amount_cents() : null, 'currency' => $this->paid_amount->currency()->value(), 'waived' => $this->waived, 'explanation' => $this->explanation);
    }
    /**
     * Format money for the explanation.
     *
     * @param Money $money Amount.
     */
    private static function format(Money $money): string
    {
        return $money->to_decimal_string() . ' ' . $money->currency()->value();
    }
}
