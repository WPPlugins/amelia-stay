<?php

/**
 * Port for the guest-facing wording of a booking policy.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingPolicySummaryTerms;
use AmeliaStay\Domain\Shared\ValueObject\PriceFormat;
/**
 * Writes the terms of a booking policy as sentences in the site language, with amounts in
 * the given price format and dates in the site date format.
 */
interface BookingPolicySummaryTextInterface
{
    /**
     * One payment sentence and one cancellation sentence.
     *
     * @param BookingPolicySummaryTerms $terms        Amounts and dates of the policy for a stay.
     * @param PriceFormat               $price_format How amounts are printed.
     *
     * @return array{payment: string, cancellation: string}
     */
    public function describe(BookingPolicySummaryTerms $terms, PriceFormat $price_format): array;
}
