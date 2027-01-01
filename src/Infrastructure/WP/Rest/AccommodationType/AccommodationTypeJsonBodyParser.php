<?php

/**
 * Parses accommodation type JSON request bodies.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\AccommodationType;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
/**
 * Reads JSON payloads from WP REST request objects and test doubles.
 */
final class AccommodationTypeJsonBodyParser
{
    /**
     * Return the request JSON payload as an array.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return array<string, mixed>
     */
    public static function body(WP_REST_Request $request): array
    {
        $body = $request->get_json_params();
        if (\is_array($body) && array() !== $body) {
            return $body;
        }
        $decoded = \json_decode($request->get_body(), \true);
        return \is_array($decoded) ? $decoded : array();
    }
}
