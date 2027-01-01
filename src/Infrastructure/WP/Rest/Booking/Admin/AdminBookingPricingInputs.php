<?php

/**
 * Pricing dependencies for staff booking preview and creation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Service\AvailabilityEngineInterface;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PricePreviewBuilder;
/** Availability and charge pricing shared by the staff preview and staff creation. */
final class AdminBookingPricingInputs
{
    /**
     * @var AvailabilityEngineInterface
     * @readonly
     */
    public AvailabilityEngineInterface $availability;
    /**
     * @var PricePreviewBuilder
     * @readonly
     */
    public PricePreviewBuilder $preview;
    /**
     * Constructor.
     *
     * @param AvailabilityEngineInterface $availability Availability and rates.
     * @param PricePreviewBuilder         $preview Charge pricing.
     */
    public function __construct(AvailabilityEngineInterface $availability, PricePreviewBuilder $preview)
    {
        $this->availability = $availability;
        $this->preview = $preview;
    }
}
