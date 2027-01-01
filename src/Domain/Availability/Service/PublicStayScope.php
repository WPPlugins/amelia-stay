<?php

/**
 * What a property sells to the public.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Active accommodation types and rate plans eligible for public booking, in display order.
 *
 * The same sets {@see CheckoutOptionsScopeResolver} evaluates, so the search results and
 * the date picker never disagree on what is sold.
 */
final class PublicStayScope
{
    /**
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * @var NightlyRateRepositoryInterface
     */
    private NightlyRateRepositoryInterface $rates;
    /**
     * Rows per repository page; pages are read until a short one is returned.
     */
    private const LIST_PAGE_SIZE = 500;
    /**
     * Constructor.
     *
     * @param RatePlanRepositoryInterface          $rate_plans          Rate plans.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation types.
     * @param NightlyRateRepositoryInterface       $rates Nightly prices.
     */
    public function __construct(RatePlanRepositoryInterface $rate_plans, AccommodationTypeRepositoryInterface $accommodation_types, NightlyRateRepositoryInterface $rates)
    {
        $this->rate_plans = $rate_plans;
        $this->accommodation_types = $accommodation_types;
        $this->rates = $rates;
    }
    /**
     * Active accommodation type ids of a property, by sort order.
     *
     * @param int $property_id Property id.
     *
     * @return list<int>
     */
    public function accommodation_type_ids(int $property_id): array
    {
        $ids = array();
        $offset = 0;
        do {
            $page = $this->accommodation_types->find_by_property(new EntityId($property_id), new AccommodationTypeQueryFilter(LifecycleStatus::Active()->value, self::LIST_PAGE_SIZE, $offset, AccommodationTypeQueryFilter::ORDER_SORT_ASC));
            foreach ($page->all() as $accommodation_type) {
                $id = $accommodation_type->id();
                if (null !== $id) {
                    $ids[] = $id;
                }
            }
            $offset += self::LIST_PAGE_SIZE;
        } while (self::LIST_PAGE_SIZE === $page->count());
        return \array_values(\array_unique($ids));
    }
    /**
     * Active types with guest prices in display order.
     *
     * @param int                $property_id Property id.
     * @param \DateTimeImmutable $from First eligible night.
     * @return list<int>
     */
    public function priced_accommodation_type_ids(int $property_id, \DateTimeImmutable $from): array
    {
        return $this->priced_ids_among($property_id, $this->accommodation_type_ids($property_id), $from);
    }
    /**
     * The given types, of any status, that have guest prices, in the given order.
     *
     * @param int                $property_id Property id.
     * @param int[]              $accommodation_type_ids Types to check.
     * @param \DateTimeImmutable $from First eligible night.
     * @return list<int>
     */
    public function priced_ids_among(int $property_id, array $accommodation_type_ids, \DateTimeImmutable $from): array
    {
        if (array() === $accommodation_type_ids) {
            return array();
        }
        $plans = $this->rate_plan_ids($property_id);
        if (array() === $plans) {
            return array();
        }
        $priced = $this->rates->accommodation_type_ids_with_rates(new EntityId($property_id), $accommodation_type_ids, $plans, $from);
        return \array_values(\array_intersect($accommodation_type_ids, $priced));
    }
    /**
     * Ids of the rate plans a guest may book, by sort order.
     *
     * @param int $property_id Property id.
     *
     * @return list<int>
     */
    public function rate_plan_ids(int $property_id): array
    {
        $ids = array();
        $offset = 0;
        do {
            $page = $this->rate_plans->find_by_property(new EntityId($property_id), new RatePlanQueryFilter(LifecycleStatus::Active()->value, \true, self::LIST_PAGE_SIZE, $offset, RatePlanQueryFilter::ORDER_SORT_ASC));
            foreach ($page->all() as $rate_plan) {
                $id = $rate_plan->get_id();
                if (null !== $id && $rate_plan->is_eligible_for_public_booking()) {
                    $ids[] = $id;
                }
            }
            $offset += self::LIST_PAGE_SIZE;
        } while (self::LIST_PAGE_SIZE === $page->count());
        return \array_values(\array_unique($ids));
    }
}
