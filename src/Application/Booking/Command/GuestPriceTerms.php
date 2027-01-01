<?php

/**
 * What the guest brings to the price of a public checkout.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Command;

defined( 'ABSPATH' ) || exit;

/** The code the guest entered and the total the guest agreed to pay. */
final class GuestPriceTerms
{
    /**
     * @var string|null
     */
    public ?string $coupon_code = null;
    /**
     * @var int|null
     */
    public ?int $accepted_total_cents = null;
    /**
     * Constructor.
     *
     * @param string|null $coupon_code          Code entered by the guest.
     * @param int|null    $accepted_total_cents Total the guest accepted; hold validation takes it from the quote when the request leaves it out.
     */
    public function __construct(?string $coupon_code = null, ?int $accepted_total_cents = null)
    {
        $this->coupon_code = $coupon_code;
        $this->accepted_total_cents = $accepted_total_cents;
    }
}
