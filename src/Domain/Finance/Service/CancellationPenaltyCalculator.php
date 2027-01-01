<?php

/**
 * Penalty amount owed for a matched cancellation rule.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Finance\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Finance\ValueObject\CancellationBasis;
use AmeliaStay\Domain\Finance\ValueObject\CancellationRule;
use AmeliaStay\Domain\Finance\ValueObject\PenaltyType;
use AmeliaStay\Domain\Shared\Service\CurrencyMinorUnits;
/**
 * Pure integer math: the penalty is calculated from the booking, never from what was paid.
 *
 * FULL = booking total; PERCENTAGE = % of booking total; NIGHTS = nights × first-night rate;
 * NONE = 0. Every penalty is capped at the booking total.
 */
final class CancellationPenaltyCalculator
{
    /**
     * Scaled value of 100 percent (penalty values carry four decimals).
     */
    private const PERCENT_DIVISOR = 100 * CancellationRule::VALUE_SCALE;
    /**
     * Penalty owed in minor units.
     *
     * @param CancellationRule  $rule  Matched rule.
     * @param CancellationBasis $basis Booking amounts frozen at booking time.
     */
    public static function penalty_cents(CancellationRule $rule, CancellationBasis $basis): int
    {
        $total = $basis->booking_total()->amount_cents();
        switch ($rule->penalty_type()) {
            case PenaltyType::None():
                $penalty = 0;
                break;
            case PenaltyType::Full():
                $penalty = $total;
                break;
            case PenaltyType::Percentage():
                $penalty = self::percentage_of($total, $rule->penalty_value_scaled(), CurrencyMinorUnits::step($basis->currency()->value()));
                break;
            case PenaltyType::Nights():
                $penalty = \intdiv($rule->penalty_value_scaled(), CancellationRule::VALUE_SCALE) * $basis->first_night()->amount_cents();
                break;
        }
        return \min($penalty, $total);
    }
    /**
     * Percentage of an amount, rounded once, half up, to a multiple of `$step` hundredths (the
     * currency's smallest unit: 100 for JPY, {@see CurrencyMinorUnits::step()}).
     *
     * @param int $amount_cents      Non-negative amount.
     * @param int $percentage_scaled Percentage in ten-thousandths (50% = 500000).
     * @param int $step              Smallest unit in hundredths.
     */
    public static function percentage_of(int $amount_cents, int $percentage_scaled, int $step = 1): int
    {
        $divisor = self::PERCENT_DIVISOR * \max(1, $step);
        return \intdiv($amount_cents * $percentage_scaled + \intdiv($divisor, 2), $divisor) * \max(1, $step);
    }
}
