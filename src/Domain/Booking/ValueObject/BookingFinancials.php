<?php

/**
 * Booking financial totals value object.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\ValueObject;

defined( 'ABSPATH' ) || exit;

use InvalidArgumentException;
/**
 * Groups monetary amounts and currency for a booking (immutable).
 */
final class BookingFinancials
{
    /**
     * @var int
     * @readonly
     */
    private int $extras_amount_cents = 0;
    /**
     * Grand total in minor currency unit.
     *
     * @var int
     */
    private int $total_amount_cents;
    /**
     * Tax portion of total.
     *
     * @var int
     */
    private int $tax_amount_cents;
    /**
     * Fee portion of total.
     *
     * @var int
     */
    private int $fee_amount_cents;
    /**
     * Deposit collected or required.
     *
     * @var int
     */
    private int $deposit_amount_cents;
    /**
     * ISO 4217 currency code.
     *
     * @var string
     */
    private string $currency;
    /**
     * Frozen length-of-stay discount in minor units.
     *
     * @var int
     */
    private int $los_discount_cents;
    /**
     * Constructor.
     *
     * @param int    $total_amount_cents   Grand total.
     * @param int    $tax_amount_cents     Tax portion.
     * @param int    $fee_amount_cents     Fee portion.
     * @param int    $deposit_amount_cents Deposit amount.
     * @param string $currency             ISO 4217 code.
     * @param int    $los_discount_cents Frozen length-of-stay discount.
     * @param int    $extras_amount_cents Frozen extras total.
     *
     * @throws InvalidArgumentException When monetary invariants are violated.
     */
    public function __construct(int $total_amount_cents, int $tax_amount_cents, int $fee_amount_cents, int $deposit_amount_cents, string $currency, int $los_discount_cents = 0, int $extras_amount_cents = 0)
    {
        $this->extras_amount_cents = $extras_amount_cents;
        $this->assert_non_negative($total_amount_cents, 'total_amount_cents must not be negative');
        $this->assert_non_negative($tax_amount_cents, 'tax_amount_cents must not be negative');
        $this->assert_non_negative($extras_amount_cents, 'extras_amount_cents must not be negative');
        $this->assert_non_negative($fee_amount_cents, 'fee_amount_cents must not be negative');
        $this->assert_non_negative($deposit_amount_cents, 'deposit_amount_cents must not be negative');
        $this->assert_not_greater_than($tax_amount_cents, $total_amount_cents, 'tax_amount_cents cannot exceed total_amount_cents');
        $this->assert_not_greater_than($fee_amount_cents, $total_amount_cents, 'fee_amount_cents cannot exceed total_amount_cents');
        $this->assert_not_greater_than($tax_amount_cents + $fee_amount_cents, $total_amount_cents, 'tax_amount_cents + fee_amount_cents cannot exceed total_amount_cents');
        $this->assert_not_greater_than($deposit_amount_cents, $total_amount_cents, 'deposit_amount_cents cannot exceed total_amount_cents');
        $this->assert_not_greater_than($extras_amount_cents, $total_amount_cents - $tax_amount_cents - $fee_amount_cents, 'Extras exceed the remaining total.');
        $this->total_amount_cents = $total_amount_cents;
        $this->tax_amount_cents = $tax_amount_cents;
        $this->fee_amount_cents = $fee_amount_cents;
        $this->deposit_amount_cents = $deposit_amount_cents;
        $this->currency = $currency;
        $this->assert_non_negative($los_discount_cents, 'los_discount_cents must not be negative');
        $this->los_discount_cents = $los_discount_cents;
    }
    /**
     * Assert amount is non-negative.
     *
     * @param int    $amount  Amount to validate.
     * @param string $message Exception message.
     *
     * @throws InvalidArgumentException When monetary invariants are violated.
     */
    private function assert_non_negative(int $amount, string $message): void
    {
        if ($amount < 0) {
            throw new InvalidArgumentException(\esc_html($message));
        }
    }
    /**
     * Assert amount is not greater than a limit.
     *
     * @param int    $amount  Amount to validate.
     * @param int    $limit   Maximum amount.
     * @param string $message Exception message.
     *
     * @throws InvalidArgumentException When monetary invariants are violated.
     */
    private function assert_not_greater_than(int $amount, int $limit, string $message): void
    {
        if ($amount > $limit) {
            throw new InvalidArgumentException(\esc_html($message));
        }
    }
    /** Frozen add-ons. */
    public function get_extras_amount_cents(): int
    {
        return $this->extras_amount_cents;
    }
    /** Accommodation and charges reconciled by the charge snapshot. */
    public function get_stay_total_cents(): int
    {
        return $this->total_amount_cents - $this->extras_amount_cents;
    }
    /**
     * Grand total in minor units.
     */
    public function get_total_amount_cents(): int
    {
        return $this->total_amount_cents;
    }
    /**
     * Tax portion in minor units.
     */
    public function get_tax_amount_cents(): int
    {
        return $this->tax_amount_cents;
    }
    /**
     * Fee portion in minor units.
     */
    public function get_fee_amount_cents(): int
    {
        return $this->fee_amount_cents;
    }
    /**
     * Deposit in minor units.
     */
    public function get_deposit_amount_cents(): int
    {
        return $this->deposit_amount_cents;
    }
    /** Frozen LOS discount in minor units. */
    public function get_los_discount_cents(): int
    {
        return $this->los_discount_cents;
    }
    /**
     * ISO 4217 currency code.
     */
    public function get_currency(): string
    {
        return $this->currency;
    }
    /**
     * Copy with an updated deposit amount (same total, tax, and currency).
     *
     * @param int $deposit_amount_cents New deposit in minor units.
     *
     * @throws InvalidArgumentException When the amount is out of range.
     */
    public function with_deposit_amount_cents(int $deposit_amount_cents): self
    {
        if ($deposit_amount_cents < 0) {
            throw new InvalidArgumentException('deposit_amount_cents must not be negative');
        }
        if ($deposit_amount_cents > $this->total_amount_cents) {
            throw new InvalidArgumentException('deposit_amount_cents cannot exceed total_amount_cents');
        }
        return new self($this->total_amount_cents, $this->tax_amount_cents, $this->fee_amount_cents, $deposit_amount_cents, $this->currency, $this->los_discount_cents, $this->extras_amount_cents);
    }
    /**
     * Copy with new grand total and tax (e.g. after stay modification repricing).
     *
     * @param int      $total_amount_cents New grand total minor units.
     * @param int      $tax_amount_cents   New tax minor units.
     * @param int|null $fee_amount_cents   New fee minor units, or null to preserve current fee.
     *
     * @throws InvalidArgumentException When deposit exceeds the new total.
     */
    public function with_grand_totals(int $total_amount_cents, int $tax_amount_cents, ?int $fee_amount_cents = null): self
    {
        if ($this->deposit_amount_cents > $total_amount_cents) {
            throw new InvalidArgumentException('deposit_amount_cents cannot exceed new total_amount_cents');
        }
        $next_fee_amount_cents = null === $fee_amount_cents ? $this->fee_amount_cents : $fee_amount_cents;
        return new self($total_amount_cents, $tax_amount_cents, $next_fee_amount_cents, $this->deposit_amount_cents, $this->currency, $this->los_discount_cents, $this->extras_amount_cents);
    }
    /**
     * Copy with repriced totals while capping the previous deposit to the new total.
     *
     * The active cancellation policy is applied immediately after this method. The
     * cap keeps the aggregate valid while that policy recalculates its requirement.
     *
     * @param int      $total_amount_cents Repriced total.
     * @param int      $tax_amount_cents   Repriced tax total.
     * @param int      $fee_amount_cents   Repriced fee total.
     * @param int|null $extras Repriced add-ons.
     */
    public function with_repriced_totals(int $total_amount_cents, int $tax_amount_cents, int $fee_amount_cents, ?int $extras = null): self
    {
        return new self($total_amount_cents, $tax_amount_cents, $fee_amount_cents, \min($this->deposit_amount_cents, $total_amount_cents), $this->currency, $this->los_discount_cents, $extras ?? $this->extras_amount_cents);
    }
}
