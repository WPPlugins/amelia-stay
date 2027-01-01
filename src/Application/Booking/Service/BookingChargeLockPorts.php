<?php

/**
 * Charge calculation and booking lock dependencies for creation flows.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Repository\BookingLockRepositoryInterface;
use AmeliaStay\Domain\Finance\Repository\ChargeRuleRepositoryInterface;
use AmeliaStay\Domain\Finance\Service\ChargeCalculator;
/**
 * Groups charge rules, calculator, session lock repository and the checkout holds for booking creation.
 */
class BookingChargeLockPorts
{
    /**
     * @var ChargeRuleRepositoryInterface
     */
    public ChargeRuleRepositoryInterface $charge_rules;
    /**
     * @var ChargeCalculator
     */
    public ChargeCalculator $tax_calc;
    /**
     * @var BookingLockRepositoryInterface
     */
    public BookingLockRepositoryInterface $locks;
    /**
     * @var BookingPaymentHold
     */
    public \AmeliaStay\Application\Booking\Service\BookingPaymentHold $payment_hold;
    /**
     * @var CheckoutSessionHold
     */
    public \AmeliaStay\Application\Booking\Service\CheckoutSessionHold $session_hold;
    /**
     * Bundles charge and lock collaborators used when creating a booking.
     *
     * @param ChargeRuleRepositoryInterface  $charge_rules Charge rules for the property.
     * @param ChargeCalculator               $tax_calc      Charge calculator.
     * @param BookingLockRepositoryInterface $locks Session lock repository.
     * @param BookingPaymentHold             $payment_hold Hold that keeps a pending booking's unit while the guest pays.
     * @param CheckoutSessionHold            $session_hold Consumes the session's hold under the accommodation type lock.
     */
    public function __construct(ChargeRuleRepositoryInterface $charge_rules, ChargeCalculator $tax_calc, BookingLockRepositoryInterface $locks, \AmeliaStay\Application\Booking\Service\BookingPaymentHold $payment_hold, \AmeliaStay\Application\Booking\Service\CheckoutSessionHold $session_hold)
    {
        $this->charge_rules = $charge_rules;
        $this->tax_calc = $tax_calc;
        $this->locks = $locks;
        $this->payment_hold = $payment_hold;
        $this->session_hold = $session_hold;
    }
}
