<?php

/**
 * Public booking quote options.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ExtensionValues;
/**
 * Optional inputs that affect the public booking quote.
 */
final class BookingInitiationQuoteOptions
{
    /**
     * @var string|null
     */
    public ?string $currency = null;
    /**
     * @var string|null
     */
    public ?string $coupon_code = null;
    /**
     * @var string|null
     */
    public ?string $guest_email = null;
    /**
     * @var ExtensionValues
     */
    public ExtensionValues $extensions;
    /**
     * Constructor.
     *
     * @param string|null     $currency    Optional explicit currency.
     * @param string|null     $coupon_code Optional coupon code.
     * @param string|null     $guest_email Optional guest email.
     * @param ExtensionValues $extensions  Values of registered request fields; none for a search.
     */
    public function __construct(?string $currency = null, ?string $coupon_code = null, ?string $guest_email = null, ?ExtensionValues $extensions = null)
    {
        $extensions ??= new ExtensionValues();
        $this->currency = $currency;
        $this->coupon_code = $coupon_code;
        $this->guest_email = $guest_email;
        $this->extensions = $extensions;
    }
}
