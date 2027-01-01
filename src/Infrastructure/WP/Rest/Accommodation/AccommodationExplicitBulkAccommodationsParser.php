<?php

/**
 * Parses explicit "accommodations" array for bulk accommodation creation payloads.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Domain\Accommodation\Service\AccommodationValidation;
use AmeliaStay\Domain\Accommodation\ValueObject\HousekeepingStatus;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Validates and maps explicit bulk accommodation entries.
 */
final class AccommodationExplicitBulkAccommodationsParser
{
    /**
     * @var \Closure
     */
    private \Closure $assert_no_unknown_fields;
    /**
     * Maximum accommodations per bulk request (guardrail).
     */
    public const BULK_MAX_ACCOMMODATIONS = 500;
    /**
     * Constructor.
     *
     * @param \Closure $assert_no_unknown_fields function( array $item, array $allowed_keys ): void.
     */
    public function __construct(\Closure $assert_no_unknown_fields)
    {
        $this->assert_no_unknown_fields = $assert_no_unknown_fields;
    }
    /**
     * Parse and validate an explicit accommodations list.
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param array<int, mixed> $accommodations        Raw list.
     *
     * @return list<array<string, mixed>>
     *
     * @throws AccommodationException When invalid.
     */
    public function parse(int $property_id, int $accommodation_type_id, array $accommodations): array
    {
        $this->assert_bounds($accommodations);
        $out = array();
        foreach ($accommodations as $index => $item) {
            $out[] = $this->map_row($property_id, $accommodation_type_id, (int) $index, $item);
        }
        $numbers = array();
        foreach ($out as $row) {
            $numbers[] = (string) $row['accommodation_number'];
        }
        AccommodationValidation::assert_bulk_accommodation_numbers_unique_in_list($numbers);
        return $out;
    }
    /**
     * Guard list size for explicit bulk create.
     *
     * @param array<int, mixed> $accommodations Raw list.
     *
     * @return void
     *
     * @throws AccommodationException When empty or too large.
     */
    private function assert_bounds(array $accommodations): void
    {
        if (array() === $accommodations) {
            throw new AccommodationException(\esc_html__('The accommodations array cannot be empty.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations'));
        }
        if (\count($accommodations) > self::BULK_MAX_ACCOMMODATIONS) {
            throw new AccommodationException(\sprintf(
                /* translators: %d: maximum bulk accommodation count */
                \esc_html__('Cannot create more than %d accommodations in one request.', 'amelia-stay'),
                \absint(self::BULK_MAX_ACCOMMODATIONS)
            ), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations'));
        }
    }
    /**
     * Map one bulk entry to a create payload row.
     *
     * @param int   $property_id  Property id.
     * @param int   $accommodation_type_id Accommodation type id.
     * @param int   $index        Zero-based index for error messages.
     * @param mixed $item         Raw entry.
     *
     * @return array<string, mixed>
     *
     * @throws AccommodationException When the entry is invalid.
     */
    private function map_row(int $property_id, int $accommodation_type_id, int $index, $item): array
    {
        if (!\is_array($item)) {
            throw new AccommodationException(\esc_html__('Each accommodation entry must be an object.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations'));
        }
        $item = \AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadBuilder::sanitize_text($item);
        $assert = $this->assert_no_unknown_fields;
        $assert($item, array('accommodation_number', 'floor', 'housekeeping_status', 'notes', 'sort_order'));
        if (!isset($item['accommodation_number']) || !\is_string($item['accommodation_number']) || '' === \trim($item['accommodation_number'])) {
            throw new AccommodationException(\esc_html__('Missing required field.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations', 'message' => \sprintf(
                /* translators: %d: zero-based index in accommodations array */
                \esc_html__('accommodation_number is required at index %d.', 'amelia-stay'),
                \absint($index)
            )));
        }
        $sort_order = 0;
        if (isset($item['sort_order'])) {
            $sort_order = self::strict_non_negative_int_at_index($item['sort_order'], $index);
        }
        return array('property_id' => $property_id, 'accommodation_type_id' => $accommodation_type_id, 'accommodation_number' => (string) $item['accommodation_number'], 'floor' => $this->normalize_floor_from_item($item, $index), 'housekeeping_status' => $this->validate_housekeeping_status($item, $index), 'notes' => $item['notes'] ?? null, 'sort_order' => $sort_order, 'status' => LifecycleStatus::Active()->value);
    }
    /**
     * Floor: null when absent/null; string for scalars; reject arrays/objects.
     *
     * @param array<string, mixed> $item  Row payload.
     * @param int                  $index Zero-based index.
     *
     * @return string|null
     *
     * @throws AccommodationException When floor is not a scalar.
     */
    private function normalize_floor_from_item(array $item, int $index): ?string
    {
        if (!\array_key_exists('floor', $item) || null === $item['floor']) {
            return null;
        }
        $floor = $item['floor'];
        if (\is_array($floor) || \is_object($floor)) {
            $e = new AccommodationException(\esc_html__('Invalid field value.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations', 'message' => \sprintf(
                /* translators: %d: zero-based index in accommodations array */
                \esc_html__('floor must be a string or null at index %d.', 'amelia-stay'),
                \absint($index)
            )));
            throw $e;
        }
        if (\is_string($floor)) {
            $t = \trim($floor);
            return '' === $t ? null : $t;
        }
        return (string) $floor;
    }
    /**
     * Housekeeping status: default clean; validate allowed enum when provided.
     *
     * @param array<string, mixed> $item  Row payload.
     * @param int                  $index Zero-based index.
     *
     * @return string
     *
     * @throws AccommodationException When value is invalid.
     */
    private function validate_housekeeping_status(array $item, int $index): string
    {
        if (!isset($item['housekeeping_status'])) {
            return HousekeepingStatus::Clean()->value;
        }
        $raw = $item['housekeeping_status'];
        if (\is_array($raw) || \is_object($raw)) {
            $e = new AccommodationException(\esc_html__('Invalid field value.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations', 'message' => \sprintf(
                /* translators: %d: zero-based index in accommodations array */
                \esc_html__('housekeeping_status must be a valid status string at index %d.', 'amelia-stay'),
                \absint($index)
            )));
            throw $e;
        }
        $str = \is_string($raw) ? \trim($raw) : (string) $raw;
        if (!HousekeepingStatus::is_valid($str)) {
            $e = new AccommodationException(\esc_html__('Invalid field value.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations', 'message' => \sprintf(
                /* translators: %d: zero-based index in accommodations array */
                \esc_html__('housekeeping_status must be a valid status string at index %d.', 'amelia-stay'),
                \absint($index)
            )));
            throw $e;
        }
        return $str;
    }
    /**
     * Parse sort_order as a non-negative integer (no floats or exponential strings).
     *
     * @param mixed $value Raw sort_order.
     * @param int   $index Accommodations array index for errors.
     *
     * @return int
     *
     * @throws AccommodationException When invalid.
     */
    private static function strict_non_negative_int_at_index($value, int $index): int
    {
        if (\is_int($value)) {
            if ($value < 0) {
                throw new AccommodationException(\esc_html__('Invalid field value.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations', 'message' => \sprintf(
                    /* translators: %d: zero-based index in accommodations array */
                    \esc_html__('sort_order must be a non-negative integer at index %d.', 'amelia-stay'),
                    \absint($index)
                )));
            }
            return $value;
        }
        if (\is_float($value)) {
            throw new AccommodationException(\esc_html__('Invalid field value.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations', 'message' => \sprintf(
                /* translators: %d: zero-based index in accommodations array */
                \esc_html__('sort_order must be a non-negative integer at index %d.', 'amelia-stay'),
                \absint($index)
            )));
        }
        if (\is_string($value)) {
            if ('' === $value || !\ctype_digit($value)) {
                throw new AccommodationException(\esc_html__('Invalid field value.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations', 'message' => \sprintf(
                    /* translators: %d: zero-based index in accommodations array */
                    \esc_html__('sort_order must be a non-negative integer at index %d.', 'amelia-stay'),
                    \absint($index)
                )));
            }
            return (int) $value;
        }
        throw new AccommodationException(\esc_html__('Invalid field value.', 'amelia-stay'), 'ameliastay_accommodation_invalid_field', 422, array('field' => 'accommodations', 'message' => \sprintf(
            /* translators: %d: zero-based index in accommodations array */
            \esc_html__('sort_order must be a non-negative integer at index %d.', 'amelia-stay'),
            \absint($index)
        )));
    }
}
