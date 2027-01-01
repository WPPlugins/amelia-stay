<?php

/**
 * Shared public availability accommodation list parsing.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Exception\AccommodationTypeException;
use WP_REST_Request;
/**
 * Validates the optional comma-separated type filter before either availability use case.
 */
final class AccommodationTypeListFilter
{
    /**
     * Parse an explicit list, preserving absence as null.
     *
     * @param WP_REST_Request $request Request with unsanitized list input.
     * @return int[]|null Unique ids in ascending order, or null when omitted.
     * @throws AccommodationTypeException When filters conflict or the list is malformed.
     */
    public static function from_request(WP_REST_Request $request): ?array
    {
        if (!$request->has_param('accommodation_type_ids')) {
            return null;
        }
        if ($request->has_param('accommodation_type_id')) {
            throw self::invalid_type(400);
        }
        $raw = $request->get_param('accommodation_type_ids');
        if (!\is_string($raw)) {
            throw self::invalid_type();
        }
        $ids = array();
        foreach (\explode(',', $raw) as $value) {
            $value = \trim($value, " \t\n\r");
            $id = \filter_var($value, \FILTER_VALIDATE_INT);
            if (1 !== \preg_match('/\A[1-9][0-9]*\z/', $value) || \false === $id) {
                throw self::invalid_type();
            }
            $ids[] = $id;
        }
        $ids = \array_values(\array_unique($ids));
        \sort($ids, \SORT_NUMERIC);
        return $ids;
    }
    /**
     * Keep malformed, unknown and unavailable list members on the existing invalid-type contract.
     *
     * @param int $status HTTP status; conflicting filter shapes are a bad request.
     */
    private static function invalid_type(int $status = 422): AccommodationTypeException
    {
        return new AccommodationTypeException('Accommodation type not found or not available for this property.', AvailabilityReasons::INVALID_ROOM_TYPE, $status);
    }
    /**
     * Describe the query string without coercing malformed input before the shared validator.
     *
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        return array('required' => \false, 'type' => 'string', 'validate_callback' => '__return_true', 'sanitize_callback' => static fn($value) => $value);
    }
}
