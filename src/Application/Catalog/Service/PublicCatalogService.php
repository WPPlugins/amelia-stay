<?php

/**
 * Reads the public catalog of a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Catalog\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Service\PublicStayScope;
use AmeliaStay\Application\Booking\Service\BookingPolicyResolver;
use AmeliaStay\Application\Catalog\DTO\PublicCatalog;
use AmeliaStay\Application\Catalog\DTO\PublicCatalogRatePlan;
use AmeliaStay\Domain\AccommodationType\Entity\AccommodationType;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Amenity\Entity\Amenity;
use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * What the booking form shows before dates are chosen (AMST-290).
 *
 * Uses the rules the public availability and booking endpoints already apply: active
 * accommodation types, and rate plans that are eligible for public booking. Prices and
 * availability are not part of it.
 */
final class PublicCatalogService
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var AccommodationTypeRepositoryInterface
     * @readonly
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * @var AmenityRepositoryInterface
     * @readonly
     */
    private AmenityRepositoryInterface $amenities;
    /**
     * @var RatePlanRepositoryInterface
     * @readonly
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var BookingPolicyResolver
     * @readonly
     */
    private BookingPolicyResolver $policies;
    /**
     * @var PublicStayScope
     * @readonly
     */
    private PublicStayScope $scope;
    /**
     * @var ClockProviderInterface
     * @readonly
     */
    private ClockProviderInterface $clock;
    /** Rows per repository page; the repositories have no unlimited read. */
    private const PAGE_SIZE = 500;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface          $properties          Properties.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation types with their amenity links.
     * @param AmenityRepositoryInterface           $amenities           Amenity definitions.
     * @param RatePlanRepositoryInterface          $rate_plans          Rate plans.
     * @param BookingPolicyResolver                $policies            Live booking policy of a rate plan.
     * @param PublicStayScope                      $scope Public price eligibility.
     * @param ClockProviderInterface               $clock Current instant.
     */
    public function __construct(PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types, AmenityRepositoryInterface $amenities, RatePlanRepositoryInterface $rate_plans, BookingPolicyResolver $policies, PublicStayScope $scope, ClockProviderInterface $clock)
    {
        $this->properties = $properties;
        $this->accommodation_types = $accommodation_types;
        $this->amenities = $amenities;
        $this->rate_plans = $rate_plans;
        $this->policies = $policies;
        $this->scope = $scope;
        $this->clock = $clock;
    }
    /**
     * Catalog of an active property.
     *
     * @param int $property_id Property id.
     *
     * @return PublicCatalog|null Null when the property does not exist, is deleted or is not active.
     */
    public function for_property(int $property_id): ?PublicCatalog
    {
        if ($property_id < 1) {
            return null;
        }
        $property = $this->properties->find_by_id(new EntityId($property_id));
        if (null === $property || LifecycleStatus::Active()->value !== (string) ($property->to_api_array()['status'] ?? '')) {
            return null;
        }
        $from = $this->clock->now()->setTimezone(new \DateTimeZone($property->to_array()['timezone']))->setTime(0, 0);
        $priced = \array_flip($this->scope->priced_accommodation_type_ids($property_id, $from));
        $types = array();
        $unpriced = array();
        foreach ($this->active_accommodation_types($property_id) as $type) {
            if (isset($priced[$type->id()])) {
                $types[] = $type;
            } else {
                $unpriced[] = (int) $type->id();
            }
        }
        return new PublicCatalog($property, $types, $this->amenities_of($types), $this->rate_plans_sold_online($property_id), $unpriced);
    }
    /**
     * Active accommodation types in display order.
     *
     * @param int $property_id Property id.
     *
     * @return array<int, AccommodationType>
     */
    private function active_accommodation_types(int $property_id): array
    {
        $types = array();
        $offset = 0;
        do {
            $page = $this->accommodation_types->find_by_property(new EntityId($property_id), new AccommodationTypeQueryFilter(LifecycleStatus::Active()->value, self::PAGE_SIZE, $offset, AccommodationTypeQueryFilter::ORDER_SORT_ASC));
            foreach ($page->all() as $type) {
                $types[] = $type;
            }
            $offset += self::PAGE_SIZE;
        } while (self::PAGE_SIZE === $page->count());
        return $types;
    }
    /**
     * Definitions of the amenities assigned to the given types, keyed by id.
     *
     * @param array<int, AccommodationType> $types Accommodation types.
     *
     * @return array<int, Amenity>
     */
    private function amenities_of(array $types): array
    {
        $used = array();
        foreach ($types as $type) {
            foreach ((array) ($type->to_api_array()['amenity_ids'] ?? array()) as $amenity_id) {
                $used[(int) $amenity_id] = \true;
            }
        }
        if (array() === $used) {
            return array();
        }
        $amenities = array();
        foreach ($this->amenities->find_catalog()->all() as $amenity) {
            $id = $amenity->id();
            if (null !== $id && isset($used[$id])) {
                $amenities[$id] = $amenity;
            }
        }
        \ksort($amenities);
        return $amenities;
    }
    /**
     * Rate plans a guest can book, each with the policy a new booking would get.
     *
     * @param int $property_id Property id.
     *
     * @return array<int, PublicCatalogRatePlan>
     */
    private function rate_plans_sold_online(int $property_id): array
    {
        $plans = $this->eligible_rate_plans($property_id);
        $policies = $this->policies->policies_for_plans($property_id, $plans);
        $sold = array();
        foreach ($plans as $plan) {
            $policy = $policies[(int) $plan->get_id()] ?? null;
            if (null !== $policy) {
                $sold[] = new PublicCatalogRatePlan($plan, $policy);
            }
        }
        return $sold;
    }
    /**
     * Active public rate plans with a booking policy, in display order.
     *
     * @param int $property_id Property id.
     *
     * @return array<int, RatePlan>
     */
    private function eligible_rate_plans(int $property_id): array
    {
        $plans = array();
        $offset = 0;
        do {
            $page = $this->rate_plans->find_by_property(new EntityId($property_id), new RatePlanQueryFilter(LifecycleStatus::Active()->value, \true, self::PAGE_SIZE, $offset, RatePlanQueryFilter::ORDER_SORT_ASC));
            foreach ($page->all() as $plan) {
                if ($plan->is_eligible_for_public_booking()) {
                    $plans[] = $plan;
                }
            }
            $offset += self::PAGE_SIZE;
        } while (self::PAGE_SIZE === $page->count());
        return $plans;
    }
}
