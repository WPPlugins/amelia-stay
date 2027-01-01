<?php

/**
 * Resolves and validates booking currencies.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\BookingRequest;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
/**
 * Shared property currency resolver for booking quote and creation flows.
 */
final class BookingCurrencyResolver
{
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface $properties Property lookup.
     */
    public function __construct(PropertyRepositoryInterface $properties)
    {
        $this->properties = $properties;
    }
    /**
     * Resolve property base currency.
     *
     * @param int $property_id Property id.
     *
     * @throws BookingException When property cannot be found.
     */
    public function resolve_property_currency(int $property_id): string
    {
        $property = $this->properties->find_by_id(new EntityId($property_id));
        if (null === $property) {
            $to_throw = new BookingException(\__('Property not found.', 'amelia-stay'), 'ameliastay_property_not_found', 404);
            throw $to_throw;
        }
        $row = $property->to_array();
        $currency = isset($row['base_currency']) && \is_string($row['base_currency']) ? \trim($row['base_currency']) : '';
        if ('' === $currency) {
            return CurrencyCode::DEFAULT_CURRENCY;
        }
        try {
            return (new CurrencyCode($currency))->value();
        } catch (DomainException $exception) {
            unset($exception);
            $to_throw = new BookingException(\sprintf(
                /* translators: %s: invalid currency code. */
                \__('Invalid property base currency: %s', 'amelia-stay'),
                $currency
            ), 'ameliastay_property_invalid_currency', 422, array('base_currency' => $currency));
            throw $to_throw;
        }
    }
    /**
     * Reject mismatched explicit client currency.
     *
     * @param string|null $request_currency  Request currency.
     * @param string      $property_currency Property currency.
     *
     * @throws BookingException When explicit currencies differ.
     */
    public function assert_request_currency_matches_property(?string $request_currency, string $property_currency): void
    {
        $currency = null !== $request_currency ? \trim($request_currency) : '';
        if ('' === $currency || \strtoupper($currency) === \strtoupper($property_currency)) {
            return;
        }
        $to_throw = new BookingException(\__('Booking currency must match the property currency.', 'amelia-stay'), 'ameliastay_booking_currency_mismatch', 422, array('currency' => $currency, 'property_currency' => $property_currency));
        throw $to_throw;
    }
    /**
     * Reject an online payment the gateway would take in a currency other than the booking's.
     *
     * Bookings are priced in the property currency; the gateway may not silently charge
     * in another one. No conversion is attempted.
     *
     * @param BookingRequest $request           Checkout request with gateway options.
     * @param string         $property_currency Property (and booking) currency.
     *
     * @throws BookingException When the configured gateway currency differs.
     */
    public function assert_gateway_currency_matches_property(BookingRequest $request, string $property_currency): void
    {
        $gateways = $request->payment_methods->all_online();
        foreach ($gateways as $method => $options) {
            $gateway_currency = \trim((string) $options->currency);
            if ('' === $gateway_currency || \strtoupper($gateway_currency) === \strtoupper($property_currency)) {
                continue;
            }
            $to_throw = new BookingException(\__('Online payment is set up for a different currency than this property. Update the payment settings before taking bookings.', 'amelia-stay'), 'ameliastay_payment_currency_mismatch', 422, array('gateway' => $method, 'gateway_currency' => \strtoupper($gateway_currency), 'property_currency' => \strtoupper($property_currency)));
            throw $to_throw;
        }
    }
}
