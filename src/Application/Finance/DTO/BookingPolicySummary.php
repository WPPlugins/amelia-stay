<?php

/**
 * Guest-facing text of a booking policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Finance\DTO;

defined( 'ABSPATH' ) || exit;

/**
 * Policy name, payment terms, cancellation terms and both terms in one line.
 */
final class BookingPolicySummary
{
    /**
     * @var string
     * @readonly
     */
    public string $name;
    /**
     * @var string
     * @readonly
     */
    public string $payment;
    /**
     * @var string
     * @readonly
     */
    public string $cancellation;
    /**
     * @var string
     * @readonly
     */
    public string $line;
    /**
     * @var string
     * @readonly
     */
    public string $named_line;
    /**
     * Constructor.
     *
     * @param string $name         Policy name, as the property entered it.
     * @param string $payment      Deposit and balance, e.g. "30% at booking · balance at the property".
     * @param string $cancellation Cancellation fees by deadline, including no-show.
     * @param string $line         Payment and cancellation as one line.
     * @param string $named_line   Policy name followed by that line, e.g. "Flexible: 30% at booking …".
     */
    public function __construct(string $name, string $payment, string $cancellation, string $line, string $named_line)
    {
        $this->name = $name;
        $this->payment = $payment;
        $this->cancellation = $cancellation;
        $this->line = $line;
        $this->named_line = $named_line;
    }
}
