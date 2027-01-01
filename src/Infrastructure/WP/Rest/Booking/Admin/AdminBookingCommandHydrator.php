<?php

/**
 * Builds {@see AdminBookingCommand} instances from admin REST JSON payloads.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\AdminBookingCommand;
use AmeliaStay\Application\Booking\Command\AdminBookingMetaSection;
use AmeliaStay\Application\Booking\Command\AdminBookingStaySection;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Infrastructure\WP\Rest\Booking\BookingRestYmdParser;
use DateTimeZone;
use DateTimeImmutable;
use InvalidArgumentException;
use WP_REST_Request;
/**
 * Parses JSON for POST /admin/bookings.
 */
final class AdminBookingCommandHydrator
{
    /** Body fields of POST /admin/bookings. */
    public const FIELDS = array('property_id', 'accommodation_type_id', 'accommodation_id', 'check_in', 'check_out', 'adults', 'children', 'rate_plan_id', 'nightly_rate_override_cents', 'source', 'payment_method', 'special_requests', 'admin_notes', 'status', 'hold_expires_at', 'guest_id', 'guest_match_id', 'guest');
    /**
     * Property lookup (currency, existence).
     *
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Scalar payload parser.
     *
     * @var AdminBookingPayloadParserInterface
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingPayloadParserInterface $payload;
    /**
     * Guest object builder.
     *
     * @var AdminBookingGuestDataBuilderInterface
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingGuestDataBuilderInterface $guest_builder;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface $properties Property lookup (currency, existence).
     */
    public function __construct(PropertyRepositoryInterface $properties)
    {
        $this->properties = $properties;
        $this->payload = new \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingPayloadParser();
        $this->guest_builder = new \AmeliaStay\Infrastructure\WP\Rest\Booking\Admin\AdminBookingGuestDataBuilder();
    }
    /**
     * Builds a command from the JSON body.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @throws InvalidArgumentException When payload is invalid.
     */
    public function from_request(WP_REST_Request $request): AdminBookingCommand
    {
        return $this->build_command_from_request($request);
    }
    /**
     * Build command from request payload.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @throws InvalidArgumentException When payload is invalid.
     */
    private function build_command_from_request(WP_REST_Request $request): AdminBookingCommand
    {
        $params = $this->payload->require_json_params($request);
        $property_id = $this->payload->require_positive_int($params, 'property_id', \esc_html__('property_id is required.', 'amelia-stay'));
        $currency = $this->resolve_property_currency($property_id);
        $guest_data = $this->guest_builder->from_params($params);
        $source = $this->payload->booking_source_from_params($params);
        $accommodation_type = $this->payload->require_positive_int($params, 'accommodation_type_id', \esc_html__('accommodation_type_id is required.', 'amelia-stay'));
        $dates = $this->parse_stay_dates($params);
        $adults = $this->adults_from_params($params);
        $children = $this->children_from_params($params);
        $rate_plan = $this->payload->optional_int_param($params['rate_plan_id'] ?? null);
        $rate_amount = $this->payload->optional_int_param($params['nightly_rate_override_cents'] ?? null);
        $accommodation_id = $this->payload->optional_int_param($params['accommodation_id'] ?? null);
        $initial_status = isset($params['status']) ? \sanitize_key((string) $params['status']) : 'confirmed';
        if (!\in_array($initial_status, array('confirmed', 'tentative'), \true)) {
            throw new InvalidArgumentException(\esc_html__('status must be confirmed or tentative.', 'amelia-stay'));
        }
        $hold_expires_at = $this->parse_hold_expiry($params['hold_expires_at'] ?? null, $initial_status);
        $guest_id = $this->optional_guest_id($params);
        return new AdminBookingCommand(new AdminBookingStaySection($property_id, $accommodation_type, $dates['check_in'], $dates['check_out'], $adults, $children, $rate_plan, $rate_amount, $accommodation_id), $guest_data, new AdminBookingMetaSection($source, $currency, $this->payload->optional_trimmed_textarea($params, 'special_requests'), $this->payload->optional_trimmed_textarea($params, 'admin_notes'), $this->payload->payment_method_from_params($params)), $initial_status, $hold_expires_at, $guest_id, $this->optional_guest_match_id($params));
    }
    /**
     * Read the opt-in email match reviewed by the booking dialog.
     *
     * @param array<string, mixed> $params JSON body.
     * @throws InvalidArgumentException When the match id is malformed.
     */
    private function optional_guest_match_id(array $params): ?int
    {
        if (!\array_key_exists('guest_match_id', $params)) {
            return null;
        }
        $value = $params['guest_match_id'];
        if (!\is_int($value) || $value < 0) {
            throw new InvalidArgumentException(\esc_html__('guest_match_id must be a non-negative integer.', 'amelia-stay'));
        }
        return $value;
    }
    /**
     * Read the optional existing guest picked in the booking form.
     *
     * @param array<string, mixed> $params JSON body.
     *
     * @throws InvalidArgumentException When guest_id is present but not a positive integer.
     */
    private function optional_guest_id(array $params): ?int
    {
        $raw = $params['guest_id'] ?? null;
        if (null === $raw || '' === $raw) {
            return null;
        }
        $is_digits = \is_int($raw) || \is_string($raw) && 1 === \preg_match('/\A[0-9]+\z/', $raw);
        if (!$is_digits || (int) $raw < 1) {
            throw new InvalidArgumentException(\esc_html__('guest_id must be a positive integer.', 'amelia-stay'));
        }
        return (int) $raw;
    }
    /**
     * Parse an optional ISO-8601 tentative hold expiry.
     *
     * @param mixed  $raw            Raw request value.
     * @param string $initial_status Requested initial status.
     *
     * @throws InvalidArgumentException When the value or status is invalid.
     */
    private function parse_hold_expiry($raw, string $initial_status): ?DateTimeImmutable
    {
        if (null === $raw || '' === \trim((string) $raw)) {
            return null;
        }
        if ('tentative' !== $initial_status) {
            throw new InvalidArgumentException(\esc_html__('hold_expires_at is only valid for tentative bookings.', 'amelia-stay'));
        }
        $expiry = $this->parse_iso8601_datetime(\trim((string) $raw));
        if (null === $expiry) {
            throw new InvalidArgumentException(\esc_html__('hold_expires_at must be a valid ISO-8601 date-time.', 'amelia-stay'), 0);
        }
        return $expiry->setTimezone(new DateTimeZone('UTC'));
    }
    /**
     * Strictly parse an ISO-8601 date-time with a required timezone.
     *
     * @param string $value Candidate value.
     */
    private function parse_iso8601_datetime(string $value): ?DateTimeImmutable
    {
        if (1 !== \preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})$/D', $value)) {
            return null;
        }
        $format = strpos($value, '.') !== \false ? '!Y-m-d\TH:i:s.uP' : '!Y-m-d\TH:i:sP';
        $expiry = DateTimeImmutable::createFromFormat($format, $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (\false === $expiry || \is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return null;
        }
        return $expiry;
    }
    /**
     * Parse and normalize stay dates.
     *
     * @param array<string, mixed> $params Request payload.
     *
     * @return array{check_in: \DateTimeImmutable, check_out: \DateTimeImmutable}
     */
    private function parse_stay_dates(array $params): array
    {
        $utc = new DateTimeZone('UTC');
        return array('check_in' => BookingRestYmdParser::parse_date_only((string) ($params['check_in'] ?? ''), $utc), 'check_out' => BookingRestYmdParser::parse_date_only((string) ($params['check_out'] ?? ''), $utc));
    }
    /**
     * Read adults count with default.
     *
     * @param array<string, mixed> $params JSON body.
     *
     * @return int
     */
    private function adults_from_params(array $params): int
    {
        return isset($params['adults']) ? (int) $params['adults'] : 1;
    }
    /**
     * Read children count with default.
     *
     * @param array<string, mixed> $params JSON body.
     *
     * @return int
     */
    private function children_from_params(array $params): int
    {
        return isset($params['children']) ? (int) $params['children'] : 0;
    }
    /**
     * Loads the property and returns its configured base currency code.
     *
     * @param int $property_id Property primary key from the payload.
     *
     * @return string ISO currency code (defaults to USD).
     *
     * @throws InvalidArgumentException When the property does not exist.
     */
    private function resolve_property_currency(int $property_id): string
    {
        $property = $this->properties->find_by_id(new EntityId($property_id));
        if (null === $property) {
            throw new InvalidArgumentException(\esc_html__('Property not found.', 'amelia-stay'));
        }
        $prop_row = $property->to_array();
        if (isset($prop_row['base_currency']) && \is_string($prop_row['base_currency']) && '' !== $prop_row['base_currency']) {
            return (string) $prop_row['base_currency'];
        }
        return 'USD';
    }
}
