<?php

/**
 * Contract for building a price-preview success payload.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Preview;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
/**
 * Assembles nightly breakdown, tax lines, and totals for a successful preview.
 */
interface PricePreviewBuilderInterface
{
    /**
     * Builds the preview payload array.
     *
     * @param int                                           $property_id Property primary key.
     * @param string                                        $currency    Base currency code.
     * @param array<string, mixed>                          $parsed      Normalised request parameters from {@see PreviewRequestProcessorInterface}.
     * @param AvailabilityResult                            $avail       Available engine result (priced nights).
     * @param array<int, array{code:string,message:string}> $warnings Non-blocking warnings.
     *
     * @return array<string, mixed>
     */
    public function build(int $property_id, string $currency, array $parsed, AvailabilityResult $avail, array $warnings = array()): array;
}
