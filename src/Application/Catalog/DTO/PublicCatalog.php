<?php

/**
 * What a property sells online, before dates are chosen.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Catalog\DTO;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use AmeliaStay\Domain\Amenity\Entity\Amenity;
use AmeliaStay\Domain\Property\Entity\Property;
/**
 * Entities of the public catalog. Which of their fields a guest sees is decided where
 * the response is built, not here.
 */
final class PublicCatalog
{
    /**
     * @var Property
     * @readonly
     */
    public Property $property;
    /**
     * @var array<int, AccommodationType>
     * @readonly
     */
    public array $accommodation_types;
    /**
     * @var array<int, Amenity>
     * @readonly
     */
    public array $amenities;
    /**
     * @var array<int, PublicCatalogRatePlan>
     * @readonly
     */
    public array $rate_plans;
    /**
     * @var int[]
     * @readonly
     */
    public array $unpriced_accommodation_type_ids = array();
    /**
     * Constructor.
     *
     * @param Property                          $property            Active property.
     * @param array<int, AccommodationType>     $accommodation_types Active types in display order.
     * @param array<int, Amenity>               $amenities           Amenities the types use, keyed by id.
     * @param array<int, PublicCatalogRatePlan> $rate_plans          Rate plans sold online in display order.
     * @param int[]                             $unpriced_accommodation_type_ids Hidden active types for editor guidance.
     */
    public function __construct(Property $property, array $accommodation_types, array $amenities, array $rate_plans, array $unpriced_accommodation_type_ids = array())
    {
        $this->property = $property;
        $this->accommodation_types = $accommodation_types;
        $this->amenities = $amenities;
        $this->rate_plans = $rate_plans;
        $this->unpriced_accommodation_type_ids = $unpriced_accommodation_type_ids;
    }
}
