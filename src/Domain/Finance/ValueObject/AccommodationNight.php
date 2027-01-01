<?php

/**
 * One priced hotel night used by date-scoped charge calculations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Finance\ValueObject;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\FinanceException;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use DateTimeImmutable;
/**
 * Immutable date-only hotel night and its accommodation amount.
 */
final class AccommodationNight
{
    /**
     * @var string
     */
    private string $date;
    /**
     * @var Money
     */
    private Money $amount;
    /**
     * Constructor.
     *
     * @param string $date   Hotel night in Y-m-d format.
     * @param Money  $amount Nightly accommodation amount.
     *
     * @throws FinanceException When the date or amount is invalid.
     */
    public function __construct(string $date, Money $amount)
    {
        $this->date = $date;
        $this->amount = $amount;
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (\false === $parsed || $parsed->format('Y-m-d') !== $date) {
            throw new FinanceException('Accommodation night date must use Y-m-d format.', 'ameliastay_finance_charge_invalid_date', 422, array('date' => \esc_html($date)));
        }
        if ($amount->amount_cents() < 0) {
            throw new FinanceException('Accommodation night amount must be non-negative.', 'ameliastay_finance_charge_invalid_rate', 422, array('date' => \esc_html($date)));
        }
    }
    /**
     * Date-only hotel night.
     */
    public function date(): string
    {
        return $this->date;
    }
    /**
     * Nightly accommodation amount.
     */
    public function amount(): Money
    {
        return $this->amount;
    }
}
