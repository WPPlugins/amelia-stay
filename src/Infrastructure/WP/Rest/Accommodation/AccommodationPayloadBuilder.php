<?php

/**
 * Build validated accommodation domain payloads from REST request bodies.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Accommodation\Service\AccommodationValidation;
use AmeliaStay\Domain\Accommodation\ValueObject\HousekeepingStatus;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\WP\Support\RequestText;
/**
 * Maps request JSON objects to accommodation create/update payload arrays.
 */
final class AccommodationPayloadBuilder
{
    private const REQUIRED_CREATE_FIELDS = array('accommodation_type_id', 'accommodation_number');
    /**
     * Scalar / structured keys accepted for PATCH payloads.
     *
     * @var string[]
     */
    private const PATCHABLE_KEYS = array('accommodation_type_id', 'accommodation_number', 'floor', 'housekeeping_status', 'notes', 'sort_order', 'status');
    /**
     * Allowed top-level keys for create and full-replace payloads.
     *
     * @var string[]
     */
    private const CREATE_AND_REPLACE_ALLOWED_KEYS = array('accommodation_type_id', 'accommodation_number', 'floor', 'housekeeping_status', 'notes', 'sort_order', 'status');
    /**
     * Body with the room number, floor and notes sanitized.
     *
     * @param array<string, mixed> $body Request body or one entry of a bulk list.
     *
     * @return array<string, mixed>
     */
    public static function sanitize_text(array $body): array
    {
        return RequestText::sanitize($body, array('accommodation_number', 'floor'), array('notes'));
    }
    /**
     * Build create payload from a request body.
     *
     * @param array<string, mixed> $body Request JSON body.
     *
     * @return array<string, mixed>
     */
    public function build_create_payload(array $body): array
    {
        $body = self::sanitize_text($body);
        $this->assert_no_unknown_fields($body, self::CREATE_AND_REPLACE_ALLOWED_KEYS);
        $this->assert_required_create_fields($body);
        return $this->normalize_payload_from_body($body);
    }
    /**
     * Build full-replace payload from a request body.
     *
     * @param array<string, mixed> $body    Request JSON body.
     * @param array<string, mixed> $current Current entity {@see Accommodation::to_array()}.
     *
     * @return array<string, mixed>
     */
    public function build_full_replace_payload(array $body, array $current): array
    {
        $body = self::sanitize_text($body);
        $this->assert_no_unknown_fields($body, self::CREATE_AND_REPLACE_ALLOWED_KEYS);
        $this->assert_required_create_fields($body);
        $defaults = array('floor' => $current['floor'] ?? null, 'notes' => $current['notes'] ?? null, 'housekeeping_status' => $current['housekeeping_status'] ?? HousekeepingStatus::Clean()->value, 'sort_order' => (int) ($current['sort_order'] ?? 0), 'status' => $current['status'] ?? LifecycleStatus::Active()->value);
        $merged_body = \array_merge($defaults, $body);
        $merged = $this->normalize_payload_from_body($merged_body);
        $merged['property_id'] = (int) ($current['property_id'] ?? 0);
        return $merged;
    }
    /**
     * Build partial update payload from a request body.
     *
     * @param array<string, mixed> $body Request JSON body.
     *
     * @return array<string, mixed>
     */
    public function build_patch_payload(array $body): array
    {
        $body = self::sanitize_text($body);
        $this->assert_no_unknown_fields($body, self::PATCHABLE_KEYS);
        $patch = array();
        foreach (self::PATCHABLE_KEYS as $key) {
            if (!\array_key_exists($key, $body)) {
                continue;
            }
            if ('accommodation_type_id' === $key) {
                $patch[$key] = \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadIntegerValidation::strict_positive($body[$key], 'accommodation_type_id');
                continue;
            }
            if ('sort_order' === $key) {
                $patch[$key] = \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadIntegerValidation::strict_non_negative($body[$key], 'sort_order');
                continue;
            }
            $patch[$key] = $body[$key];
        }
        return $patch;
    }
    /**
     * Build list of create payloads for bulk endpoint (explicit list).
     *
     * @param int                  $property_id Property id from URL.
     * @param array<string, mixed> $body        Request body (accommodation_type_id + accommodations or range).
     *
     * @return list<array<string, mixed>>
     *
     * @throws AccommodationException When the body is invalid.
     */
    public function build_bulk_create_payloads(int $property_id, array $body): array
    {
        $allowed_top = array('accommodation_type_id', 'accommodations', 'range');
        $this->assert_no_unknown_fields($body, $allowed_top);
        if (!isset($body['accommodation_type_id'])) {
            $this->throw_missing_field('accommodation_type_id', \esc_html__('This field is required.', 'amelia-stay'));
        }
        $accommodation_type_id = \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadIntegerValidation::strict_positive($body['accommodation_type_id'], 'accommodation_type_id');
        $has_accommodations = isset($body['accommodations']) && \is_array($body['accommodations']);
        $has_range = isset($body['range']) && \is_array($body['range']);
        if ($has_accommodations === $has_range) {
            throw new AccommodationException(\esc_html__('Provide either a "accommodations" array or a "range" object.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations'));
        }
        if ($has_accommodations) {
            return $this->bulk_payloads_from_accommodations_list($property_id, $accommodation_type_id, $body['accommodations']);
        }
        return $this->bulk_payloads_from_range($property_id, $accommodation_type_id, $body['range']);
    }
    /**
     * Normalize body into a domain payload (without property_id).
     *
     * @param array<string, mixed> $body Request body.
     *
     * @return array<string, mixed>
     *
     * @throws AccommodationException When status is invalid.
     */
    private function normalize_payload_from_body(array $body): array
    {
        $status = isset($body['status']) ? (string) $body['status'] : LifecycleStatus::Active()->value;
        if (LifecycleStatus::Deleted()->value === $status) {
            throw new AccommodationException(\esc_html__('Cannot set deleted status via create or replace.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'status'));
        }
        $hk = isset($body['housekeeping_status']) ? (string) $body['housekeeping_status'] : HousekeepingStatus::Clean()->value;
        $sort_order = isset($body['sort_order']) ? \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadIntegerValidation::strict_non_negative($body['sort_order'], 'sort_order') : 0;
        return array('accommodation_type_id' => \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadIntegerValidation::strict_positive($body['accommodation_type_id'], 'accommodation_type_id'), 'accommodation_number' => (string) $body['accommodation_number'], 'floor' => $body['floor'] ?? null, 'housekeeping_status' => $hk, 'notes' => $body['notes'] ?? null, 'sort_order' => $sort_order, 'status' => $status);
    }
    /**
     * Build payloads from explicit accommodations array.
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param array<int, mixed> $accommodations        List of accommodation objects.
     *
     * @return list<array<string, mixed>>
     *
     * @throws AccommodationException When the list is invalid.
     */
    private function bulk_payloads_from_accommodations_list(int $property_id, int $accommodation_type_id, array $accommodations): array
    {
        $parser = new \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationExplicitBulkAccommodationsParser(function (array $item, array $allowed_keys): void {
            $this->assert_no_unknown_fields($item, $allowed_keys);
        });
        return $parser->parse($property_id, $accommodation_type_id, $accommodations);
    }
    /**
     * Build payloads from range shorthand.
     *
     * @param int                  $property_id  Property id.
     * @param int                  $accommodation_type_id Accommodation type id.
     * @param array<string, mixed> $range        Range object.
     *
     * @return list<array<string, mixed>>
     *
     * @throws AccommodationException When the range is invalid.
     */
    private function bulk_payloads_from_range(int $property_id, int $accommodation_type_id, array $range): array
    {
        $this->assert_no_unknown_fields($range, array('prefix', 'start', 'end', 'floor'));
        list($start, $end) = $this->parse_validated_bulk_range_start_end($range);
        $count = $end - $start + 1;
        if ($count > \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationExplicitBulkAccommodationsParser::BULK_MAX_ACCOMMODATIONS) {
            throw new AccommodationException(\sprintf(
                /* translators: %d: maximum bulk accommodation count */
                \esc_html__('Cannot create more than %d accommodations in one request.', 'amelia-stay'),
                \absint(\AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationExplicitBulkAccommodationsParser::BULK_MAX_ACCOMMODATIONS)
            ), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'range'));
        }
        // Leading whitespace is dropped by accommodation number trimming anyway; trailing
        // whitespace is a deliberate separator (`QA 101`) and must survive.
        $prefix = isset($range['prefix']) ? \ltrim((string) $range['prefix']) : '';
        $floor = self::sanitize_text($range)['floor'] ?? null;
        $out = array();
        for ($n = $start; $n <= $end; ++$n) {
            $out[] = array('property_id' => $property_id, 'accommodation_type_id' => $accommodation_type_id, 'accommodation_number' => \sanitize_text_field($prefix . (string) $n), 'floor' => $floor, 'housekeeping_status' => HousekeepingStatus::Clean()->value, 'notes' => null, 'sort_order' => 0, 'status' => LifecycleStatus::Active()->value);
        }
        $numbers = array();
        foreach ($out as $row) {
            $numbers[] = (string) $row['accommodation_number'];
        }
        AccommodationValidation::assert_bulk_accommodation_numbers_unique_in_list($numbers);
        return $out;
    }
    /**
     * Parse and validate range start/end (inclusive, non-negative, ordered).
     *
     * @param array<string, mixed> $range Range object.
     *
     * @return array{0: int, 1: int}
     *
     * @throws AccommodationException When invalid.
     */
    private function parse_validated_bulk_range_start_end(array $range): array
    {
        foreach (array('start', 'end') as $key) {
            if (!isset($range[$key])) {
                throw new AccommodationException(\esc_html__('Range start and end must be integers.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'range'));
            }
        }
        $start = \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadIntegerValidation::strict_non_negative($range['start'], 'range');
        $end = \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadIntegerValidation::strict_non_negative($range['end'], 'range');
        if ($start > $end) {
            throw new AccommodationException(\esc_html__('Range start cannot be greater than end.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'range'));
        }
        return array($start, $end);
    }
    /**
     * Assert required fields for create / replace.
     *
     * @param array<string, mixed> $body Request body.
     *
     * @return void
     *
     * @throws AccommodationException When missing.
     */
    private function assert_required_create_fields(array $body): void
    {
        foreach (self::REQUIRED_CREATE_FIELDS as $key) {
            if ('accommodation_type_id' === $key) {
                if (!isset($body[$key])) {
                    $this->throw_missing_field($key, \esc_html__('This field is required.', 'amelia-stay'));
                }
                \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadIntegerValidation::strict_positive($body[$key], 'accommodation_type_id');
                continue;
            }
            if (!isset($body[$key]) || !\is_string($body[$key]) || '' === \trim((string) $body[$key])) {
                $this->throw_missing_field($key, \esc_html__('This field is required.', 'amelia-stay'));
            }
        }
    }
    /**
     * Throw structured missing-field exception.
     *
     * @param string $key     Field key.
     * @param string $message Human message.
     *
     * @return void
     *
     * @throws AccommodationException Always.
     */
    private function throw_missing_field(string $key, string $message): void
    {
        throw new AccommodationException(\esc_html__('Missing required field.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => \esc_html($key), 'message' => \esc_html($message)));
    }
    /**
     * Assert that request payload contains only allowed top-level fields.
     *
     * @param array<string, mixed> $body         Request body.
     * @param string[]             $allowed_keys Allowed top-level keys.
     *
     * @return void
     *
     * @throws AccommodationException When an unknown field is present.
     */
    private function assert_no_unknown_fields(array $body, array $allowed_keys): void
    {
        foreach (\array_keys($body) as $key) {
            if (\in_array((string) $key, $allowed_keys, \true)) {
                continue;
            }
            throw new AccommodationException(\sprintf(
                /* translators: %s: unknown request field name. */
                \esc_html__('Unknown field: %s.', 'amelia-stay'),
                \esc_html((string) $key)
            ), 'ameliastay_accommodation_invalid_field', 422, array('field' => \esc_html((string) $key), 'message' => \esc_html__('Unknown field.', 'amelia-stay')));
        }
    }
}
