<?php

/**
 * Result DTO returned by BookingCreationService::create().
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Extras\DTO\StayExtrasQuote;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Payment\ValueObject\PaymentIntentResult;
use DateTimeImmutable;
/**
 * Carries the persisted booking the selected method and the optional gateway intent.
 */
final class BookingCreationResult
{
    /**
     * @var Booking
     * @readonly
     */
    public Booking $booking;
    /**
     * @var PaymentIntentResult|null
     * @readonly
     */
    public ?PaymentIntentResult $payment_intent = null;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $payment_method = null;
    /**
     * @var DateTimeImmutable|null
     * @readonly
     */
    public ?DateTimeImmutable $payment_hold_expires_at = null;
    /**
     * @var StayExtrasQuote|null
     * @readonly
     */
    public ?StayExtrasQuote $extras = null;
    /**
     * Constructor.
     *
     * @param Booking                  $booking        Persisted booking entity.
     * @param PaymentIntentResult|null $payment_intent Set when a PaymentIntent was created; null when no online payment is due.
     * @param string|null              $payment_method Selected online gateway or null.
     * @param DateTimeImmutable|null   $payment_hold_expires_at Until when a pending booking keeps its unit while the guest pays; null when it needs no hold.
     * @param StayExtrasQuote|null     $extras Checkout selection.
     */
    public function __construct(Booking $booking, ?PaymentIntentResult $payment_intent = null, ?string $payment_method = null, ?DateTimeImmutable $payment_hold_expires_at = null, ?StayExtrasQuote $extras = null)
    {
        $this->booking = $booking;
        $this->payment_intent = $payment_intent;
        $this->payment_method = $payment_method;
        $this->payment_hold_expires_at = $payment_hold_expires_at;
        $this->extras = $extras;
    }
}
