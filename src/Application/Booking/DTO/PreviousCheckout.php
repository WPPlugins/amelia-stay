<?php

/**
 * The checkout a session already has when it asks for a new quote.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken;
/**
 * The previous session token, and the booking the guest abandons, if they name one.
 *
 * The session hold of the token is always replaced. The payment hold of a pending booking
 * opened from the token is released only when the request names that booking by its
 * confirmation token: a duplicated tab shares the session token but never learned about a
 * booking another tab is paying for (V-01).
 */
final class PreviousCheckout
{
    /**
     * @var string
     */
    public string $session_token;
    /**
     * @var BookingConfirmationToken|null
     */
    public ?BookingConfirmationToken $abandoned_booking = null;
    /**
     * Constructor.
     *
     * @param string                        $session_token     Token from an earlier initiate.
     * @param BookingConfirmationToken|null $abandoned_booking Confirmation token of the pending booking the guest gives up; null when none is named.
     */
    public function __construct(string $session_token, ?BookingConfirmationToken $abandoned_booking = null)
    {
        $this->session_token = $session_token;
        $this->abandoned_booking = $abandoned_booking;
    }
}
