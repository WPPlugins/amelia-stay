<?php

/**
 * Manual room-assignment request validation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
/**
 * Validates and normalizes the assignment PATCH body.
 */
final class BookingAssignmentRequestHydrator
{
    /**
     * Hydrate a strict assignment request.
     *
     * @param mixed $params JSON request parameters.
     *
     * @return array{accommodation_id:int|null,expected_version:string|null}
     * @throws BookingException When the request body is invalid.
     */
    public function hydrate($params): array
    {
        if (!\is_array($params)) {
            throw new BookingException('JSON request body must be an object.', 'ameliastay_booking_invalid_field', 422);
        }
        if (!\array_key_exists('accommodation_id', $params)) {
            throw new BookingException('accommodation_id is required and may be null.', 'ameliastay_booking_invalid_field', 422);
        }
        $accommodation_id = $params['accommodation_id'];
        if (null !== $accommodation_id && (!\is_int($accommodation_id) || $accommodation_id < 1)) {
            throw new BookingException('accommodation_id must be a positive integer or null.', 'ameliastay_booking_invalid_field', 422);
        }
        $expected_version = $params['expected_version'] ?? null;
        if (null !== $expected_version && (!\is_string($expected_version) || 1 !== \preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $expected_version))) {
            throw new BookingException('expected_version must be a UTC timestamp returned by assignment options.', 'ameliastay_booking_invalid_field', 422);
        }
        return array('accommodation_id' => $accommodation_id, 'expected_version' => $expected_version);
    }
}
