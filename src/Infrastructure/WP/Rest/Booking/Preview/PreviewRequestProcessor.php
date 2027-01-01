<?php

/**
 * Parses and validates a price-preview REST request.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Preview;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingRestYmdParser;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use WP_REST_Request;
use WP_REST_Response;
/**
 * Reads preview query parameters into a normalised array and validates rate-plan presence.
 */
final class PreviewRequestProcessor implements \AmeliaStay\Infrastructure\WP\Rest\Booking\Preview\PreviewRequestProcessorInterface
{
    /**
     * REST error factory with the same signature as AbstractController::error().
     *
     * @var Closure
     */
    private Closure $rest_error;
    /**
     * Constructor.
     *
     * @param Closure $rest_error REST error factory.
     */
    public function __construct(Closure $rest_error)
    {
        $this->rest_error = $rest_error;
    }
    /**
     * {@inheritDoc}
     *
     * @param WP_REST_Request $request REST request with preview query args.
     * @return \WP_REST_Response|mixed[]
     */
    public function process(WP_REST_Request $request)
    {
        $parsed = $this->parse($request);
        $error = $this->validate_rate_plan($parsed);
        return null !== $error ? $error : $parsed;
    }
    /**
     * Reads preview query parameters into a normalised array shape.
     *
     * @param WP_REST_Request $request REST request with preview query args.
     *
     * @return array{
     *     check_in: DateTimeImmutable,
     *     check_out: DateTimeImmutable,
     *     accommodation_type_id: int,
     *     accommodation_id: int|null,
     *     adults: int,
     *     children: int,
     *     override: int|null,
     *     use_override: bool,
     *     rate_plan_id: int|null
     * }
     */
    private function parse(WP_REST_Request $request): array
    {
        $utc = new DateTimeZone('UTC');
        $check_in = BookingRestYmdParser::parse_date_only((string) $request->get_param('check_in'), $utc);
        $check_out = BookingRestYmdParser::parse_date_only((string) $request->get_param('check_out'), $utc);
        $override_raw = $request->get_param('nightly_rate_override_cents');
        $override = null !== $override_raw ? (int) $override_raw : null;
        $use_override = null !== $override && $override > 0;
        $rate_plan_param = $request->get_param('rate_plan_id');
        $rate_plan_id = null !== $rate_plan_param ? (int) $rate_plan_param : null;
        $room_param = $request->get_param('accommodation_id');
        $room_id = null !== $room_param && (int) $room_param > 0 ? (int) $room_param : null;
        return array('check_in' => $check_in, 'check_out' => $check_out, 'accommodation_type_id' => (int) $request->get_param('accommodation_type_id'), 'accommodation_id' => $room_id, 'adults' => (int) ($request->get_param('adults') ?? 1), 'children' => (int) ($request->get_param('children') ?? 0), 'override' => $override, 'use_override' => $use_override, 'rate_plan_id' => $rate_plan_id);
    }
    /**
     * Returns a REST error when rate_plan_id is missing and no override is set.
     *
     * @param array<string, mixed> $parsed Output of {@see parse()}.
     *
     * @return WP_REST_Response|null Error response or null when validation passes.
     */
    private function validate_rate_plan(array $parsed): ?WP_REST_Response
    {
        if ($parsed['use_override']) {
            return null;
        }
        if (null !== $parsed['rate_plan_id'] && $parsed['rate_plan_id'] > 0) {
            return null;
        }
        return ($this->rest_error)('ameliastay_booking_validation_failed', \__('rate_plan_id is required unless nightly_rate_override_cents is a positive value.', 'amelia-stay'), 422);
    }
}
