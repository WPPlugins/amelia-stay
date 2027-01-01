<?php

/**
 * Normalize accommodation type amenity payload fields.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Exception\AccommodationTypeException;
/**
 * Converts canonical assignments or compatibility ids/slugs into assignment rows.
 */
final class AccommodationTypeAmenityPayloadNormalizer
{
    /**
     * @var AmenityRepositoryInterface|null
     * @readonly
     */
    private ?AmenityRepositoryInterface $amenities = null;
    /**
     * Constructor.
     *
     * @param AmenityRepositoryInterface|null $amenities Amenity catalog for legacy slug resolution.
     */
    public function __construct(?AmenityRepositoryInterface $amenities = null)
    {
        $this->amenities = $amenities;
    }
    /**
     * Reject ambiguous amenity payloads.
     *
     * @param array<string, mixed> $body Request body.
     * @throws AccommodationTypeException When multiple amenity fields are present.
     */
    public function assert_unambiguous(array $body): void
    {
        $fields = array_values(array_filter(array('amenities', 'amenity_ids', 'amenity_assignments'), static fn(string $field): bool => array_key_exists($field, $body)));
        if (count($fields) <= 1) {
            return;
        }
        throw new AccommodationTypeException(esc_html__('Provide only one amenity assignment field.', 'amelia-stay'), 'ameliastay_accommodation_type_amenity_fields_conflict', 422, array('fields' => array_map('esc_html', $fields)));
    }
    /**
     * Check whether a payload changes amenity assignments.
     *
     * @param array<string, mixed> $body Request body.
     */
    public function has_field(array $body): bool
    {
        return array_key_exists('amenities', $body) || array_key_exists('amenity_ids', $body) || array_key_exists('amenity_assignments', $body);
    }
    /**
     * Normalize canonical assignments or compatibility ids/slugs.
     *
     * @param array<string, mixed>             $body                Request body.
     * @param array<int, array<string, mixed>> $current_assignments Existing assignments.
     *
     * @return array<int, int|array<string, mixed>>
     *
     * @throws AccommodationTypeException When assignment fields are invalid.
     */
    public function normalize(array $body, array $current_assignments): array
    {
        if (array_key_exists('amenity_assignments', $body)) {
            return $this->canonical_assignments($body['amenity_assignments']);
        }
        $ids = $this->resolve_ids($body);
        $current_by_id = array();
        foreach ($current_assignments as $assignment) {
            if (is_array($assignment)) {
                $current_by_id[(int) ($assignment['amenity_id'] ?? 0)] = $assignment;
            }
        }
        return array_map(static fn(int $id): array => array('amenity_id' => $id, 'is_featured' => !empty($current_by_id[$id]['is_featured']), 'slug' => $current_by_id[$id]['slug'] ?? null), $ids);
    }
    /**
     * Validate canonical assignment input.
     *
     * @param mixed $assignments Assignment input.
     * @return array<int, int|array<string, mixed>>
     * @throws AccommodationTypeException When assignments are not an array.
     */
    private function canonical_assignments($assignments): array
    {
        if (!is_array($assignments)) {
            throw new AccommodationTypeException(esc_html__('amenity_assignments must be an array.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'amenity_assignments'));
        }
        return array_values($assignments);
    }
    /**
     * Resolve canonical ids or temporary legacy slugs.
     *
     * @param array<string, mixed> $body Request body.
     * @return int[]
     * @throws AccommodationTypeException When fields or slugs are invalid.
     */
    private function resolve_ids(array $body): array
    {
        if (array_key_exists('amenity_ids', $body)) {
            return $this->canonical_ids($body['amenity_ids']);
        }
        if (!array_key_exists('amenities', $body)) {
            return array();
        }
        return $this->legacy_slug_ids($body['amenities']);
    }
    /**
     * Validate canonical ids.
     *
     * @param mixed $ids Amenity ids input.
     * @return int[]
     * @throws AccommodationTypeException When ids are not an array.
     */
    private function canonical_ids($ids): array
    {
        if (!is_array($ids)) {
            throw new AccommodationTypeException(esc_html__('amenity_ids must be an array.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'amenity_ids'));
        }
        return array_map('intval', $ids);
    }
    /**
     * Resolve compatibility slugs through the amenity catalog.
     *
     * @param mixed $amenities Amenity slugs input.
     * @return int[]
     * @throws AccommodationTypeException When slugs are invalid or unknown.
     */
    private function legacy_slug_ids($amenities): array
    {
        if (!is_array($amenities) || null === $this->amenities) {
            throw new AccommodationTypeException(esc_html__('Amenities must be an array of known slugs.', 'amelia-stay'), 'ameliastay_accommodation_type_invalid_field', 422, array('field' => 'amenities'));
        }
        $slugs = array_map('strval', $amenities);
        $found = $this->amenities->find_by_slugs($slugs);
        $ids = array();
        foreach ($slugs as $slug) {
            if (!isset($found[$slug])) {
                throw new AccommodationTypeException(esc_html__('One or more amenity slugs do not exist.', 'amelia-stay'), 'ameliastay_amenity_not_found', 422, array('field' => 'amenities', 'slug' => esc_html($slug)));
            }
            $ids[] = (int) $found[$slug]->id();
        }
        return $ids;
    }
}
