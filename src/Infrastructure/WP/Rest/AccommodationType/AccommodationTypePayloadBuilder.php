<?php

/**
 * Build validated accommodation type domain payloads from REST request bodies.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use AmeliaStay\Infrastructure\WP\Support\RequestText;
use AmeliaStay\Infrastructure\WP\Support\SlugFromName;
/**
 * Maps request JSON objects to accommodation type create/update payload arrays.
 */
final class AccommodationTypePayloadBuilder
{
    /**
     * Amenity payload compatibility normalizer.
     *
     * @var AccommodationTypeAmenityPayloadNormalizer
     * @readonly
     */
    private \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeAmenityPayloadNormalizer $amenity_normalizer;
    /**
     * Constructor.
     *
     * @param AmenityRepositoryInterface|null $amenities Amenity catalog used for legacy slug resolution.
     */
    public function __construct(?AmenityRepositoryInterface $amenities = null)
    {
        $this->amenity_normalizer = new \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypeAmenityPayloadNormalizer($amenities);
    }
    /**
     * Required fields for create and full replace payloads.
     *
     * @var string[]
     */
    private const REQUIRED_FIELDS = array('name', 'base_occupancy', 'max_occupancy', 'max_adults', 'bed_configurations');
    /**
     * Scalar / structured keys accepted for PATCH payloads.
     *
     * @var string[]
     */
    private const PATCHABLE_KEYS = array('name', 'slug', 'code', 'description', 'short_description', 'base_occupancy', 'max_occupancy', 'max_adults', 'max_children', 'size_sqm', 'bed_configurations', 'amenities', 'amenity_ids', 'amenity_assignments', 'photos', 'buffer_nights_before', 'buffer_nights_after', 'sort_order', 'status');
    /**
     * Allowed top-level keys for create and full-replace payloads.
     *
     * @var string[]
     */
    private const CREATE_AND_REPLACE_ALLOWED_KEYS = array('name', 'slug', 'code', 'description', 'short_description', 'base_occupancy', 'max_occupancy', 'max_adults', 'max_children', 'size_sqm', 'bed_configurations', 'amenities', 'amenity_ids', 'amenity_assignments', 'photos', 'buffer_nights_before', 'buffer_nights_after', 'sort_order', 'status');
    /**
     * Build create payload from a request body.
     *
     * @param array<string, mixed> $body Request JSON body.
     *
     * @return array<string, mixed>
     */
    public function build_create_payload(array $body): array
    {
        $body = $this->sanitize_text($body);
        $this->amenity_normalizer->assert_unambiguous($body);
        $this->assert_no_unknown_fields($body, self::CREATE_AND_REPLACE_ALLOWED_KEYS);
        $this->assert_required_fields($body, \esc_html__('This field is required.', 'amelia-stay'));
        return $this->normalize_payload_from_body($body, array());
    }
    /**
     * Build full-replace payload from a request body.
     *
     * @param array<string, mixed> $body    Request JSON body.
     * @param array<string, mixed> $current Current entity {@see AccommodationType::to_array()}.
     *
     * @return array<string, mixed>
     */
    public function build_full_replace_payload(array $body, array $current): array
    {
        $body = $this->sanitize_text($body);
        $this->amenity_normalizer->assert_unambiguous($body);
        $this->assert_no_unknown_fields($body, self::CREATE_AND_REPLACE_ALLOWED_KEYS);
        $this->assert_required_fields($body, \esc_html__('This field is required for full update.', 'amelia-stay'));
        $merged = $this->normalize_payload_from_body($body, (array) ($current['amenity_assignments'] ?? array()));
        $merged['property_id'] = (int) ($current['property_id'] ?? 0);
        return $merged;
    }
    /**
     * Build partial update payload from a request body.
     *
     * @param array<string, mixed> $body    Request JSON body.
     * @param array<string, mixed> $current Current entity payload.
     *
     * @return array<string, mixed>
     */
    public function build_patch_payload(array $body, array $current = array()): array
    {
        $body = $this->sanitize_text($body);
        $this->amenity_normalizer->assert_unambiguous($body);
        $this->assert_no_unknown_fields($body, self::PATCHABLE_KEYS);
        $patch = array();
        foreach (self::PATCHABLE_KEYS as $key) {
            if (\array_key_exists($key, $body)) {
                $patch[$key] = $body[$key];
            }
        }
        if ($this->amenity_normalizer->has_field($patch)) {
            $patch['amenity_assignments'] = $this->amenity_normalizer->normalize($patch, (array) ($current['amenity_assignments'] ?? array()));
            unset($patch['amenities'], $patch['amenity_ids']);
        }
        if (isset($patch['slug'])) {
            $patch['slug'] = $this->sanitize_slug_value((string) $patch['slug']);
        }
        return $patch;
    }
    /**
     * Body with its names, descriptions, bed names and photo captions sanitized.
     *
     * @param array<string, mixed> $body Request body.
     *
     * @return array<string, mixed>
     */
    private function sanitize_text(array $body): array
    {
        $body = RequestText::sanitize($body, array('name', 'code'), array('description', 'short_description'));
        if (isset($body['bed_configurations'])) {
            $body['bed_configurations'] = RequestText::sanitize_each($body['bed_configurations'], array('name'));
        }
        if (isset($body['photos'])) {
            $body['photos'] = RequestText::sanitize_each($body['photos'], array('caption'));
        }
        return $body;
    }
    /**
     * Normalize body into a domain payload (without property_id).
     *
     * @param array<string, mixed>             $body                Request body.
     * @param array<int, array<string, mixed>> $current_assignments Current assignments.
     *
     * @return array<string, mixed>
     *
     * @throws AccommodationTypeException When status or fields are invalid.
     */
    private function normalize_payload_from_body(array $body, array $current_assignments): array
    {
        $max_children = isset($body['max_children']) ? (int) $body['max_children'] : 0;
        $status = isset($body['status']) ? (string) $body['status'] : LifecycleStatus::Active()->value;
        if (LifecycleStatus::Deleted()->value === $status) {
            throw new AccommodationTypeException(\esc_html__('Cannot set deleted status via create or replace.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'status'));
        }
        return array('name' => (string) $body['name'], 'slug' => $this->resolve_slug($body), 'code' => $body['code'] ?? null, 'description' => $body['description'] ?? null, 'short_description' => $body['short_description'] ?? null, 'base_occupancy' => (int) $body['base_occupancy'], 'max_occupancy' => (int) $body['max_occupancy'], 'max_adults' => (int) $body['max_adults'], 'max_children' => $max_children, 'size_sqm' => $body['size_sqm'] ?? null, 'bed_configurations' => $body['bed_configurations'] ?? array(), 'amenity_assignments' => $this->amenity_normalizer->normalize($body, $current_assignments), 'photos' => $body['photos'] ?? null, 'buffer_nights_before' => isset($body['buffer_nights_before']) ? (int) $body['buffer_nights_before'] : 0, 'buffer_nights_after' => isset($body['buffer_nights_after']) ? (int) $body['buffer_nights_after'] : 0, 'sort_order' => isset($body['sort_order']) ? (int) $body['sort_order'] : 0, 'status' => $status);
    }
    /**
     * Assert required fields exist.
     *
     * @param array<string, mixed> $body    Request body.
     * @param string               $message Validation message.
     *
     * @return void
     *
     * @throws AccommodationTypeException When a required field is missing.
     */
    private function assert_required_fields(array $body, string $message): void
    {
        foreach (self::REQUIRED_FIELDS as $key) {
            $this->assert_one_required_field($body, $message, $key);
        }
    }
    /**
     * Validate a single required field from the list.
     *
     * @param array<string, mixed> $body    Request body.
     * @param string               $message Validation message.
     * @param string               $key     Field key.
     *
     * @return void
     *
     * @throws AccommodationTypeException When missing or wrong type.
     */
    private function assert_one_required_field(array $body, string $message, string $key): void
    {
        if ('bed_configurations' === $key) {
            if (!\array_key_exists($key, $body) || !\is_array($body[$key])) {
                $this->throw_missing_field($key, $message);
            }
            return;
        }
        if (!\array_key_exists($key, $body)) {
            $this->throw_missing_field($key, $message);
            return;
        }
        if (\in_array($key, array('base_occupancy', 'max_occupancy', 'max_adults'), \true)) {
            if (!\is_numeric($body[$key])) {
                $this->throw_missing_field($key, $message);
            }
            return;
        }
        if (!\is_string($body[$key]) || '' === \trim((string) $body[$key])) {
            $this->throw_missing_field($key, $message);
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
     * @throws AccommodationTypeException Always.
     */
    private function throw_missing_field(string $key, string $message): void
    {
        throw new AccommodationTypeException(\esc_html__('Missing required field.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => \esc_html($key), 'message' => \esc_html($message)));
    }
    /**
     * Assert that request payload contains only allowed top-level fields.
     *
     * @param array<string, mixed> $body          Request body.
     * @param string[]             $allowed_keys Allowed top-level keys.
     *
     * @return void
     *
     * @throws AccommodationTypeException When an unknown field is present.
     */
    private function assert_no_unknown_fields(array $body, array $allowed_keys): void
    {
        foreach (\array_keys($body) as $key) {
            if (\in_array((string) $key, $allowed_keys, \true)) {
                continue;
            }
            throw new AccommodationTypeException(\sprintf(
                /* translators: %s: unknown request field name. */
                \esc_html__('Unknown field: %s.', 'amelia-stay'),
                \esc_html((string) $key)
            ), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => \esc_html((string) $key), 'message' => \esc_html__('Unknown field.', 'amelia-stay')));
        }
    }
    /**
     * Resolve explicit or generated slug value: a slug sent by the client wins; otherwise the slug
     * is derived from the name (transliterated, so a Cyrillic name still gets a valid slug).
     *
     * @param array<string, mixed> $body Request body.
     *
     * @return string
     */
    private function resolve_slug(array $body): string
    {
        $slug = isset($body['slug']) ? (string) $body['slug'] : '';
        if ('' !== \trim($slug)) {
            return $this->sanitize_slug_value($slug);
        }
        return SlugFromName::dashed((string) ($body['name'] ?? ''), 'room-type');
    }
    /**
     * Sanitize raw slug with WordPress helper.
     *
     * @param string $slug Raw slug value.
     *
     * @return string
     */
    private function sanitize_slug_value(string $slug): string
    {
        return \sanitize_title($slug);
    }
}
