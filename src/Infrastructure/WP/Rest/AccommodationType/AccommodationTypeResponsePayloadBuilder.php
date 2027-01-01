<?php

/**
 * Accommodation type REST response payloads.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\AccommodationType;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Infrastructure\Clock\UtcClock;
/**
 * Builds list and detail accommodation type API payloads.
 */
final class AccommodationTypeResponsePayloadBuilder
{
    /**
     * @var PublicStayScope|null
     */
    private ?PublicStayScope $scope = null;
    /**
     * Current time for the price-presence check.
     *
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Constructor.
     *
     * @param ClockProviderInterface|null $clock Current time; defaults to UTC now.
     * @param PublicStayScope|null        $scope Public price eligibility.
     */
    public function __construct(?ClockProviderInterface $clock = null, ?PublicStayScope $scope = null)
    {
        $this->scope = $scope;
        $this->clock = $clock ?? new UtcClock();
    }
    /**
     * Price presence of the listed types, whatever their status, keyed by type id.
     *
     * @param Property            $property Property being listed.
     * @param AccommodationType[] $accommodation_types Types in the response.
     * @return array<int,int>
     */
    public function priced_types(Property $property, array $accommodation_types): array
    {
        $ids = array();
        foreach ($accommodation_types as $accommodation_type) {
            $id = $accommodation_type->id();
            if (null !== $id) {
                $ids[] = $id;
            }
        }
        $today = $this->clock->now()->setTimezone(new \DateTimeZone($property->to_array()['timezone']));
        return \array_flip((($nullsafeVariable1 = $this->scope) ? $nullsafeVariable1->priced_ids_among((int) $property->id(), $ids, $today) : null) ?? array());
    }
    /**
     * Build list API payload with unit-count enrichment.
     *
     * @param AccommodationType $accommodation_type Accommodation type.
     * @param array<int, int>   $unit_counts         Optional count map.
     * @param array<int, int>   $priced Priced type id map.
     *
     * @return array<string, mixed>
     */
    public function list_payload(AccommodationType $accommodation_type, array $unit_counts = array(), array $priced = array()): array
    {
        $data = $accommodation_type->to_api_array();
        $id = (int) ($data['id'] ?? 0);
        $data['unit_count'] = $id > 0 ? (int) ($unit_counts[$id] ?? 0) : 0;
        $payload = array('id' => $data['id'], 'property_id' => $data['property_id'], 'name' => $data['name'], 'slug' => $data['slug'], 'code' => $data['code'], 'base_occupancy' => $data['base_occupancy'], 'max_occupancy' => $data['max_occupancy'], 'max_adults' => $data['max_adults'], 'max_children' => $data['max_children'], 'bed_configurations' => $data['bed_configurations'], 'buffer_nights_before' => $data['buffer_nights_before'], 'buffer_nights_after' => $data['buffer_nights_after'], 'has_price' => isset($priced[$id]), 'unit_count' => $data['unit_count'], 'sort_order' => $data['sort_order'], 'status' => $data['status'], 'created_at' => $data['created_at'], 'updated_at' => $data['updated_at']);
        return $payload;
    }
    /**
     * Build detail API payload with photos.
     *
     * @param AccommodationType $accommodation_type Accommodation type.
     * @param array<int, int>   $unit_counts         Optional count map.
     * @param array<int, int>   $priced Priced type id map.
     *
     * @return array<string, mixed>
     */
    public function detail_payload(AccommodationType $accommodation_type, array $unit_counts = array(), array $priced = array()): array
    {
        $data = $accommodation_type->to_api_array();
        $id = (int) ($data['id'] ?? 0);
        $data['unit_count'] = $id > 0 ? (int) ($unit_counts[$id] ?? 0) : 0;
        $data['has_price'] = isset($priced[$id]);
        $data['photos'] = $this->enrich_photo_payloads($data['photos'] ?? array());
        /**
         * Filters the details of an accommodation type before they are sent.
         *
         * @param array<string,mixed> $data        Accommodation type.
         * @param int                 $property_id Property of the type.
         */
        return (array) \apply_filters('ameliastay_accommodation_type_detail', $data, $accommodation_type->property_id());
    }
    /**
     * Add WordPress media URLs to accommodation type photo references.
     *
     * @param mixed $photos Stored photo references.
     *
     * @return list<array<string, mixed>>
     */
    private function enrich_photo_payloads($photos): array
    {
        $enriched = array();
        foreach ((new \AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePhotoResolver())->resolve($photos) as $photo) {
            $enriched[] = array('attachment_id' => $photo['attachment_id'], 'sort_order' => $photo['sort_order'], 'caption' => $photo['caption'], 'url' => $photo['url'], 'thumbnail_url' => $photo['thumbnail_url'], 'alt' => $photo['alt']);
        }
        return $enriched;
    }
}
