<?php

/**
 * Resolves current and legacy booking accommodation type request fields.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
/**
 * Keeps deprecated room_type_id request compatibility outside the controller.
 */
final class BookingAccommodationTypeIdResolver
{
    /**
     * Resolve the current accommodation_type_id field or deprecated room_type_id alias.
     *
     * @param WP_REST_Request $request Request.
     *
     * @return int Positive accommodation type id.
     *
     * @throws \InvalidArgumentException When neither field is present.
     */
    public static function resolve(WP_REST_Request $request): int
    {
        $id = $request->has_param('accommodation_type_id') ? (int) $request->get_param('accommodation_type_id') : (int) $request->get_param('room_type_id');
        if ($id < 1) {
            throw new \InvalidArgumentException(\esc_html__('Accommodation type ID is required.', 'amelia-stay'));
        }
        return $id;
    }
}
