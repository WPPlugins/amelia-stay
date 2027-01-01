<?php

/**
 * Booking creation request DTO.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Application\Booking\Command;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Guest\ValueObject\GuestIdDocumentData;
use AmeliaStay\Domain\Booking\ValueObject\BookingSource;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\Shared\ValueObject\ExtensionValues;
use DateTimeImmutable;
/**
 * Parameters for the booking creation flow; hold validation binds an omitted rate plan and accepted total.
 */
final class BookingRequest
{
    /**
     * @var GuestIdDocumentData|null
     */
    public ?GuestIdDocumentData $id_document = null;
    /**
     * @var ExtensionValues
     */
    public ExtensionValues $extensions;
    /**
     * Property scope.
     *
     * @var int
     */
    public int $property_id;
    /**
     * Accommodation type FK.
     *
     * @var int
     */
    public int $accommodation_type_id;
    /**
     * Rate plan FK; 0 when omitted, then bound to the quoted plan by hold validation.
     *
     * @var int
     */
    public int $rate_plan_id;
    /**
     * Arrival date.
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $check_in;
    /**
     * Departure date.
     *
     * @var DateTimeImmutable
     */
    public DateTimeImmutable $check_out;
    /**
     * Adult count.
     *
     * @var int
     */
    public int $adults;
    /**
     * Child count.
     *
     * @var int
     */
    public int $children;
    /**
     * Guest payload.
     *
     * @var GuestData
     */
    public GuestData $guest_data;
    /**
     * Lock session token.
     *
     * @var string
     */
    public string $session_token;
    /**
     * Origination channel.
     *
     * @var BookingSource
     */
    public BookingSource $source;
    /**
     * Guest notes.
     *
     * @var string|null
     */
    public ?string $special_requests;
    /**
     * ISO 4217 currency code.
     *
     * @var string|null
     */
    public ?string $currency = null;
    /**
     * Coupon code and accepted total of the guest.
     *
     * @var GuestPriceTerms
     */
    public \AmeliaStay\Application\Booking\Command\GuestPriceTerms $price_terms;
    /**
     * Enabled gateway settings for this checkout.
     *
     * @var EnabledPaymentMethods
     */
    public \AmeliaStay\Application\Booking\Command\EnabledPaymentMethods $payment_methods;
    /**
     * Optional guest gateway choice.
     *
     * @var string|null
     */
    public ?string $payment_method = null;
    /**
     * Start with no online gateway enabled, no coupon and no accepted total.
     *
     * @param GuestIdDocumentData|null $id_document Optional public guest registration.
     * @param ExtensionValues          $extensions  Values of registered request fields.
     */
    public function __construct(?GuestIdDocumentData $id_document = null, ?ExtensionValues $extensions = null)
    {
        $extensions ??= new ExtensionValues();
        $this->id_document = $id_document;
        $this->extensions = $extensions;
        $this->payment_methods = new \AmeliaStay\Application\Booking\Command\EnabledPaymentMethods();
        $this->price_terms = new \AmeliaStay\Application\Booking\Command\GuestPriceTerms();
    }
}
