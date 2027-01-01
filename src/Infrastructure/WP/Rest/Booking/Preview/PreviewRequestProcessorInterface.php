<?php

/**
 * Contract for parsing and validating a price-preview REST request.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Preview;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;
/**
 * Parses preview query parameters and validates rate-plan presence.
 */
interface PreviewRequestProcessorInterface
{
    /**
     * Parses and validates the preview request.
     *
     * @param WP_REST_Request $request REST request with preview query args.
     *
     * @return WP_REST_Response|array<string, mixed> A validation error response, or the parsed parameter map.
     */
    public function process(WP_REST_Request $request);
}
