<?php

/**
 * Parses scalar fields for admin booking command hydration.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\BookingSource;
use InvalidArgumentException;
use WP_REST_Request;
/**
 * Provides normalized accessors and validation for admin booking payload fields.
 */
final class AdminBookingPayloadParser implements \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingPayloadParserInterface
{
    /**
     * Requires a JSON object body on the REST request.
     *
     * @param WP_REST_Request $request Incoming admin booking request.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidArgumentException When the body is not a JSON object.
     */
    public function require_json_params(WP_REST_Request $request): array
    {
        $params = $request->get_json_params();
        if (!\is_array($params)) {
            throw new InvalidArgumentException(\esc_html__('Invalid JSON body.', 'amelia-stay'));
        }
        return $params;
    }
    /**
     * Requires a positive integer field in the JSON body.
     *
     * @param array<string, mixed> $params  JSON body.
     * @param string               $key     Field key.
     * @param string               $message Validation message.
     *
     * @return int
     *
     * @throws InvalidArgumentException When key is missing or invalid.
     */
    public function require_positive_int(array $params, string $key, string $message): int
    {
        $value = isset($params[$key]) ? (int) $params[$key] : 0;
        if ($value < 1) {
            throw new InvalidArgumentException(\esc_html($message));
        }
        return $value;
    }
    /**
     * Parses an optional integer from a JSON scalar (empty string becomes null).
     *
     * @param mixed $raw Raw JSON field value.
     *
     * @return int|null
     */
    public function optional_int_param($raw): ?int
    {
        if (null === $raw) {
            return null;
        }
        $str = (string) $raw;
        return '' !== $str ? (int) $str : null;
    }
    /**
     * Reads an optional textarea field and returns null when blank after trim.
     *
     * @param array<string, mixed> $params JSON body.
     * @param string               $key    Field name on the JSON object.
     *
     * @return string|null
     */
    public function optional_trimmed_textarea(array $params, string $key): ?string
    {
        if (!isset($params[$key])) {
            return null;
        }
        $text = \sanitize_textarea_field((string) $params[$key]);
        return '' !== \trim($text) ? $text : null;
    }
    /**
     * Parses the booking source enum from JSON.
     *
     * @param array<string, mixed> $params JSON body.
     *
     * @return BookingSource
     *
     * @throws InvalidArgumentException When the source value is missing or invalid.
     */
    public function booking_source_from_params(array $params): BookingSource
    {
        $source_raw = isset($params['source']) ? \sanitize_key((string) $params['source']) : '';
        if ('' === $source_raw) {
            throw new InvalidArgumentException(\esc_html__('source is required (manual or phone).', 'amelia-stay'));
        }
        $source = BookingSource::tryFrom($source_raw);
        if (!\in_array($source, array(BookingSource::Manual(), BookingSource::Phone()), \true)) {
            throw new InvalidArgumentException(\esc_html__('source must be manual or phone.', 'amelia-stay'));
        }
        return $source;
    }
    /**
     * Parses an optional constrained payment_method value from JSON.
     *
     * @param array<string, mixed> $params JSON body.
     *
     * @return string|null
     *
     * @throws InvalidArgumentException When payment_method is not an allowed value.
     */
    public function payment_method_from_params(array $params): ?string
    {
        $payment = isset($params['payment_method']) ? \sanitize_key((string) $params['payment_method']) : null;
        $payment = null !== $payment && '' !== $payment ? $payment : null;
        if (null === $payment) {
            return null;
        }
        if (!\in_array($payment, array('bank_transfer', 'unpaid'), \true)) {
            throw new InvalidArgumentException(\esc_html__('payment_method must be bank_transfer or unpaid.', 'amelia-stay'));
        }
        return $payment;
    }
}
