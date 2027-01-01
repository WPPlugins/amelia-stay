<?php

/**
 * Contract for admin booking scalar field parsing.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\BookingSource;
use WP_REST_Request;
/**
 * Normalises and validates scalar fields from admin booking JSON payloads.
 */
interface AdminBookingPayloadParserInterface
{
    /**
     * Requires a JSON object body on the REST request.
     *
     * @param WP_REST_Request $request Incoming admin booking request.
     *
     * @return array<string, mixed>
     *
     * @throws \InvalidArgumentException When the body is not a JSON object.
     */
    public function require_json_params(WP_REST_Request $request): array;
    /**
     * Requires a positive integer field in the JSON body.
     *
     * @param array<string, mixed> $params  JSON body.
     * @param string               $key     Field key.
     * @param string               $message Validation message.
     *
     * @throws \InvalidArgumentException When key is missing or not a positive integer.
     */
    public function require_positive_int(array $params, string $key, string $message): int;
    /**
     * Parses an optional integer from a JSON scalar (empty string becomes null).
     *
     * @param mixed $raw Raw JSON field value.
     */
    public function optional_int_param($raw): ?int;
    /**
     * Reads an optional textarea field; returns null when blank after trim.
     *
     * @param array<string, mixed> $params JSON body.
     * @param string               $key    Field name on the JSON object.
     */
    public function optional_trimmed_textarea(array $params, string $key): ?string;
    /**
     * Parses the booking source enum from JSON.
     *
     * @param array<string, mixed> $params JSON body.
     *
     * @throws \InvalidArgumentException When source is missing or invalid.
     */
    public function booking_source_from_params(array $params): BookingSource;
    /**
     * Parses an optional constrained payment_method value from JSON.
     *
     * @param array<string, mixed> $params JSON body.
     *
     * @throws \InvalidArgumentException When payment_method is not an allowed value.
     */
    public function payment_method_from_params(array $params): ?string;
}
