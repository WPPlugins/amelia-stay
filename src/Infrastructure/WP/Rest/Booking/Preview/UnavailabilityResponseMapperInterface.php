<?php

/**
 * Contract for mapping an unavailability result to a REST error response.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Preview;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityResult;
use WP_REST_Response;
/**
 * Returns a REST error for an unavailable stay, or null when the stay is available.
 */
interface UnavailabilityResponseMapperInterface
{
    /**
     * Maps an availability result to a REST error, if applicable.
     *
     * @param AvailabilityResult $avail        Engine result for the stay.
     * @param bool               $use_override Whether a nightly rate override replaces the rate plan.
     *
     * @return WP_REST_Response|null Null when the stay is available.
     */
    public function map(AvailabilityResult $avail, bool $use_override): ?WP_REST_Response;
}
