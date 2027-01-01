<?php

/**
 * Rate limiter contract.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Middleware;

defined( 'ABSPATH' ) || exit;

use WP_Error;
/**
 * Checks whether a request is within the configured rate limit.
 */
interface RateLimiterInterface
{
    /**
     * Check whether the current request is allowed under the rate limit.
     *
     * @param string $endpoint_key Unique key for the endpoint being limited.
     *
     * @return true|WP_Error
     */
    public function check_request(string $endpoint_key = 'default');
}
