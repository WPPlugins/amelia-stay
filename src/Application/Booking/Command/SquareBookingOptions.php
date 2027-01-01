<?php

/**
 * Square charge parameters extracted from property settings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Command;

defined( 'ABSPATH' ) || exit;

/**
 * Holds the Square settings resolved from amst_properties for a single booking request,
 * and the payment token the guest's browser got from the Square Web Payments SDK.
 */
final class SquareBookingOptions
{
    /**
     * @var string
     * @readonly
     */
    public string $currency;
    /**
     * @var string
     * @readonly
     */
    public string $credentials;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $source_id = null;
    /**
     * @var string|null
     * @readonly
     */
    public ?string $verification_token = null;
    /**
     * Constructor.
     *
     * @param string      $currency           ISO 4217 lowercase currency the Square location charges in; the property currency.
     * @param string      $credentials        SquareConnection::credentials() of the property.
     * @param string|null $source_id          Single-use payment token from the guest's browser.
     * @param string|null $verification_token Buyer verification token (3-D Secure), when the SDK asked for one.
     */
    public function __construct(string $currency, string $credentials, ?string $source_id = null, ?string $verification_token = null)
    {
        $this->currency = $currency;
        $this->credentials = $credentials;
        $this->source_id = $source_id;
        $this->verification_token = $verification_token;
    }
    /**
     * The same settings with the guest's payment token.
     *
     * @param string|null $source_id          Payment token.
     * @param string|null $verification_token Buyer verification token.
     */
    public function with_token(?string $source_id, ?string $verification_token): self
    {
        return new self($this->currency, $this->credentials, $source_id, $verification_token);
    }
}
