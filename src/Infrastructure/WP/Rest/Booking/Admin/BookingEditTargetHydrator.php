<?php

/**
 * Hydrates normalized booking edit targets from REST JSON.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Admin;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingEditTarget;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Infrastructure\WP\Rest\Booking\Request\BookingRequestFields;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use WP_REST_Request;
/**
 * Enforces the complete edit-target transport contract.
 */
final class BookingEditTargetHydrator
{
    /** Required keys in a complete edit target. @var list<string> */
    private const REQUIRED_FIELDS = array('accommodation_type_id', 'accommodation_id', 'check_in', 'check_out', 'adults', 'children', 'rate_plan_id', 'nightly_rate_override_cents', 'hold_expires_at', 'special_requests', 'admin_notes');
    /** Body fields of the edit preview and the edit itself. @var list<string> */
    private const REQUEST_FIELDS = array('id', 'property_id', 'target', 'version_token');
    /**
     * Refuse a field the edit does not change, rather than save less than the request asked for.
     *
     * An unknown key of the target is refused also when it is empty: an empty list in an edit asks to remove something.
     * The target may repeat the property of the request; an edit cannot move a booking to another one.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @throws BookingException When the request or its target carries an unknown field.
     */
    public function refuse_unknown_fields(WP_REST_Request $request): void
    {
        BookingRequestFields::refuse_unknown($request, self::REQUEST_FIELDS);
        $params = $request->get_json_params();
        $target = \is_array($params['target'] ?? null) ? $params['target'] : array();
        $property = \absint($request->get_param('property_id'));
        if (\in_array($target['property_id'] ?? null, array($property, (string) $property), \true)) {
            unset($target['property_id']);
        }
        $unknown = \array_diff(\array_map('strval', \array_keys($target)), self::REQUIRED_FIELDS);
        if (array() !== $unknown) {
            $exception = BookingException::unsupported_field(\sanitize_key(\reset($unknown)));
            throw $exception;
        }
    }
    /**
     * Hydrate a complete normalized target.
     *
     * @param WP_REST_Request $request REST request.
     *
     * @throws InvalidArgumentException When the target is incomplete or invalid.
     */
    public function from_request(WP_REST_Request $request): BookingEditTarget
    {
        $params = $request->get_json_params();
        $target = \is_array($params['target'] ?? null) ? $params['target'] : array();
        foreach (self::REQUIRED_FIELDS as $field) {
            if (!\array_key_exists($field, $target)) {
                throw new InvalidArgumentException(\esc_html__('Complete booking edit target is required.', 'amelia-stay'));
            }
        }
        return new BookingEditTarget(array('accommodation_type_id' => $this->required_integer($target['accommodation_type_id'], 'accommodation_type_id'), 'accommodation_id' => $this->nullable_positive_int($target['accommodation_id'], 'accommodation_id'), 'check_in' => \sanitize_text_field((string) $target['check_in']), 'check_out' => \sanitize_text_field((string) $target['check_out']), 'adults' => $this->required_integer($target['adults'], 'adults'), 'children' => $this->required_integer($target['children'], 'children'), 'rate_plan_id' => $this->nullable_positive_int($target['rate_plan_id'], 'rate_plan_id'), 'nightly_rate_override_cents' => $this->nullable_positive_int($target['nightly_rate_override_cents'], 'nightly_rate_override_cents'), 'hold_expires_at' => $this->nullable_datetime($target['hold_expires_at']), 'special_requests' => $this->nullable_textarea($target['special_requests']), 'admin_notes' => $this->nullable_textarea($target['admin_notes'])));
    }
    /**
     * Normalize a required integer JSON field without accepting partial numbers.
     *
     * @param mixed  $value Input value.
     * @param string $field Field name.
     *
     * @throws InvalidArgumentException When the value is not an integer.
     */
    private function required_integer($value, string $field): int
    {
        if (\is_int($value)) {
            return $value;
        }
        if (\is_string($value) && 1 === \preg_match('/^\d+$/D', $value)) {
            return (int) $value;
        }
        throw new InvalidArgumentException(\sprintf(
            // translators: %s is a JSON request field name.
            \esc_html__('%s must be an integer.', 'amelia-stay'),
            \sanitize_key($field)
        ));
    }
    /**
     * Normalize an optional positive integer.
     *
     * @param mixed  $value Input value.
     * @param string $field Field name.
     *
     * @throws InvalidArgumentException When the value is invalid.
     */
    private function nullable_positive_int($value, string $field): ?int
    {
        if (null === $value) {
            return null;
        }
        if (\is_int($value)) {
            $normalized = $value;
        } elseif (\is_string($value) && 1 === \preg_match('/^\d+$/D', $value)) {
            $normalized = (int) $value;
        } else {
            throw new InvalidArgumentException(\sprintf(
                // translators: %s is a JSON request field name.
                \esc_html__('%s must be a positive integer or null.', 'amelia-stay'),
                \sanitize_key($field)
            ));
        }
        if ($normalized < 1) {
            throw new InvalidArgumentException(\sprintf(
                // translators: %s is a JSON request field name.
                \esc_html__('%s must be a positive integer or null.', 'amelia-stay'),
                \sanitize_key($field)
            ));
        }
        return $normalized;
    }
    /**
     * Normalize an optional UTC date-time.
     *
     * @param mixed $value Input value.
     *
     * @throws InvalidArgumentException When the value is invalid.
     */
    private function nullable_datetime($value): ?string
    {
        if (null === $value || '' === \trim((string) $value)) {
            return null;
        }
        try {
            return (new DateTimeImmutable((string) $value))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
        } catch (\Throwable $exception) {
            throw new InvalidArgumentException(\esc_html__('hold_expires_at must be a valid date-time.', 'amelia-stay'));
        }
    }
    /**
     * Normalize optional free text.
     *
     * @param mixed $value Input value.
     */
    private function nullable_textarea($value): ?string
    {
        if (null === $value) {
            return null;
        }
        $text = \sanitize_textarea_field((string) $value);
        return '' === \trim($text) ? null : $text;
    }
}
