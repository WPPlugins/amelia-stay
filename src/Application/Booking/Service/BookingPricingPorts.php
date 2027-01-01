<?php

/**
 * Booking pricing collaborators.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Extras\Port\StayExtrasInterface;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
/**
 * Groups pricing collaborators used by booking creation flows.
 */
final class BookingPricingPorts
{
    /**
     * @var BookingChargePricingService
     */
    public \AmeliaStay\Application\Booking\Service\BookingChargePricingService $charge_pricing;
    /**
     * @var BookingCurrencyResolver
     */
    public \AmeliaStay\Application\Booking\Service\BookingCurrencyResolver $currency_resolver;
    /**
     * @var AccommodationPricingService
     */
    public \AmeliaStay\Application\Booking\Service\AccommodationPricingService $accommodation_pricing;
    /**
     * @var PaymentGatewayRegistry
     */
    public PaymentGatewayRegistry $gateways;
    /**
     * @var StayExtrasInterface
     */
    public StayExtrasInterface $extras;
    /**
     * Constructor.
     *
     * @param BookingChargePricingService $charge_pricing        Charge pricing.
     * @param BookingCurrencyResolver     $currency_resolver     Currency resolver.
     * @param AccommodationPricingService $accommodation_pricing Accommodation pricing.
     * @param PaymentGatewayRegistry      $gateways              Gateway amount policies.
     * @param StayExtrasInterface         $extras                Stay extras service.
     */
    public function __construct(\AmeliaStay\Application\Booking\Service\BookingChargePricingService $charge_pricing, \AmeliaStay\Application\Booking\Service\BookingCurrencyResolver $currency_resolver, \AmeliaStay\Application\Booking\Service\AccommodationPricingService $accommodation_pricing, PaymentGatewayRegistry $gateways, StayExtrasInterface $extras)
    {
        $this->charge_pricing = $charge_pricing;
        $this->currency_resolver = $currency_resolver;
        $this->accommodation_pricing = $accommodation_pricing;
        $this->gateways = $gateways;
        $this->extras = $extras;
    }
}
