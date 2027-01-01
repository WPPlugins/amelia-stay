<?php

/**
 * Values the registered booking request fields read from one request.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Request;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\ExtensionValues;
/** Everything stays null or empty when no module registers a field. */
final class BookingRequestInputs
{
    /**
     * Values only the module that read them uses; core passes them on with the checkout.
     *
     * @var ExtensionValues
     */
    public ExtensionValues $extensions;
    /**
     * Code the guest entered.
     *
     * @var string|null
     */
    public ?string $coupon_code = null;
    /**
     * Email the code is checked against before the guest details are sent.
     *
     * @var string|null
     */
    public ?string $guest_email = null;
    /** Start without values. */
    public function __construct()
    {
        $this->extensions = new ExtensionValues();
    }
}
