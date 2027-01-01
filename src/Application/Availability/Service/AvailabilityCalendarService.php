<?php

/**
 * Public per-day availability of a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Availability\DTO\AvailabilityCalendarRange;
use AmeliaStay\Application\Availability\DTO\AvailabilityCalendarResult;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Service\AvailabilityCalendarBuilder;
use AmeliaStay\Domain\Availability\Service\PropertyInventoryLedger;
use AmeliaStay\Domain\Availability\Service\StayDateClosureResolver;
use AmeliaStay\Domain\Availability\ValueObject\AvailabilityReasons;
use AmeliaStay\Domain\Availability\ValueObject\NightlyInventorySnapshot;
use AmeliaStay\Domain\Availability\ValueObject\StayDateClosures;
use AmeliaStay\Domain\Exception\AccommodationTypeException;
use AmeliaStay\Domain\Exception\PricingException;
use AmeliaStay\Domain\Exception\PropertyException;
use AmeliaStay\Domain\Property\Entity\Property;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Entity\RatePlan;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Restriction\Entity\Restriction;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\DateRange;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Answers, for every day of a range, whether a stay can start there and whether one cannot end there,
 * for a whole property or one accommodation type. Every source is read once for the whole range, so
 * the cost of a request does not depend on the number of days.
 *
 * Pure PHP: exception messages are plain English and are translated at the REST boundary
 * ({@see \AmeliaStay\Infrastructure\WP\Error\DomainExceptionConverter}).
 */
class AvailabilityCalendarService
{
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * @var RatePlanRepositoryInterface
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var RestrictionRepositoryInterface
     */
    private RestrictionRepositoryInterface $restrictions;
    /**
     * @var NightlyRateRepositoryInterface
     */
    private NightlyRateRepositoryInterface $nightly_rates;
    /**
     * @var PropertyInventoryLedger
     */
    private PropertyInventoryLedger $inventory;
    /**
     * @var StayDateClosureResolver
     */
    private StayDateClosureResolver $closures;
    /**
     * @var AvailabilityCalendarBuilder
     */
    private AvailabilityCalendarBuilder $builder;
    /**
     * @var ClockProviderInterface
     */
    private ClockProviderInterface $clock;
    /**
     * Largest inclusive range of one request, in days.
     */
    public const MAX_RANGE_DAYS = 90;
    /**
     * Page size when listing accommodation types and rate plans; pages are read until a short one.
     */
    private const LIST_PAGE_SIZE = 500;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface          $properties          Property lookup (status, timezone).
     * @param AccommodationTypeRepositoryInterface $accommodation_types Accommodation types of the property.
     * @param RatePlanRepositoryInterface          $rate_plans          Rate plans of the property.
     * @param RestrictionRepositoryInterface       $restrictions        Restriction rows of the property.
     * @param NightlyRateRepositoryInterface       $nightly_rates       Nightly rates (existence only).
     * @param PropertyInventoryLedger              $inventory           Remaining units per type and night.
     * @param StayDateClosureResolver              $closures            Arrival and departure closures.
     * @param AvailabilityCalendarBuilder          $builder             Combines inventory and closures.
     * @param ClockProviderInterface               $clock               Current instant.
     */
    public function __construct(PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types, RatePlanRepositoryInterface $rate_plans, RestrictionRepositoryInterface $restrictions, NightlyRateRepositoryInterface $nightly_rates, PropertyInventoryLedger $inventory, StayDateClosureResolver $closures, AvailabilityCalendarBuilder $builder, ClockProviderInterface $clock)
    {
        $this->properties = $properties;
        $this->accommodation_types = $accommodation_types;
        $this->rate_plans = $rate_plans;
        $this->restrictions = $restrictions;
        $this->nightly_rates = $nightly_rates;
        $this->inventory = $inventory;
        $this->closures = $closures;
        $this->builder = $builder;
        $this->clock = $clock;
    }
    /**
     * Per-day availability for the inclusive range.
     *
     * @param int        $property_id           Property id.
     * @param int|null   $accommodation_type_id Limit to one accommodation type; null for the whole property.
     * @param string     $from                  First day (Y-m-d).
     * @param string     $to                    Last day (Y-m-d).
     * @param int[]|null $accommodation_type_ids Explicit subset, or null when omitted.
     *
     * @throws PropertyException          When the property is unknown, deleted or inactive (404).
     * @throws AccommodationTypeException When the type is not an active type of the property (422).
     * @throws PricingException           When the dates or the range are invalid (422).
     */
    public function calendar(int $property_id, ?int $accommodation_type_id, string $from, string $to, ?array $accommodation_type_ids = null): AvailabilityCalendarResult
    {
        $property = $this->active_property($property_id);
        $type_ids = $this->requested_type_ids($property_id, $accommodation_type_id, $accommodation_type_ids);
        $range = AvailabilityCalendarRange::from_strings($from, $to, self::MAX_RANGE_DAYS);
        $type_ids = $type_ids ?? $this->active_type_ids($property_id);
        $now = $this->clock->now();
        $today = $now->setTimezone(new DateTimeZone((string) $property->to_array()['timezone']))->format('Y-m-d');
        $dates = $range->dates();
        $bookable = \array_values(\array_filter($dates, static fn(DateTimeImmutable $date): bool => $date->format('Y-m-d') >= $today));
        $snapshots = array();
        $closures = StayDateClosures::all_closed();
        if (array() !== $bookable && array() !== $type_ids) {
            $closures = $this->resolve_closures($property_id, $type_ids, $bookable, $now);
            $snapshots = $this->snapshots($property_id, $type_ids, $bookable, $closures->longest_arrival_nights());
        }
        return new AvailabilityCalendarResult($property_id, $accommodation_type_id, $range->from(), $range->to(), $today, $this->builder->build($dates, $today, $type_ids, $snapshots, $closures), null === $accommodation_type_ids ? null : $type_ids);
    }
    /**
     * Validate every explicitly requested type before any availability reads.
     *
     * @param int        $property_id Property id.
     * @param int|null   $type_id     Single type filter.
     * @param int[]|null $type_ids    List filter.
     * @return int[]|null Validated unique ascending ids, or null for the whole property.
     * @throws AccommodationTypeException When any listed type is invalid.
     */
    private function requested_type_ids(int $property_id, ?int $type_id, ?array $type_ids): ?array
    {
        if (null !== $type_id) {
            return array($this->active_type_id($property_id, $type_id));
        }
        if (null === $type_ids) {
            return null;
        }
        $ids = array();
        foreach ($type_ids as $id) {
            $ids[] = $this->active_type_id($property_id, $id);
        }
        $ids = \array_values(\array_unique($ids));
        \sort($ids, \SORT_NUMERIC);
        return $ids;
    }
    /**
     * Remaining units per type for the days that can still be booked, and for the nights after the
     * last one that the shortest allowed stay from it still covers.
     *
     * @param int                 $property_id Property id.
     * @param int[]               $type_ids    In-scope accommodation types.
     * @param DateTimeImmutable[] $dates       Days from today on, ascending and not empty.
     * @param int                 $nights      Longest of the shortest stays from those days.
     *
     * @return array<int, NightlyInventorySnapshot>
     */
    private function snapshots(int $property_id, array $type_ids, array $dates, int $nights): array
    {
        $last = $dates[\count($dates) - 1]->modify('+' . (\max(1, $nights) - 1) . ' days');
        return $this->inventory->snapshots($property_id, $type_ids, $dates[0], $last);
    }
    /**
     * Arrival and departure closures for the days that can still be booked.
     *
     * @param int                 $property_id Property id.
     * @param int[]               $type_ids    In-scope accommodation types.
     * @param DateTimeImmutable[] $dates       Days from today on, ascending and not empty.
     * @param DateTimeImmutable   $now         Current instant.
     */
    private function resolve_closures(int $property_id, array $type_ids, array $dates, DateTimeImmutable $now): StayDateClosures
    {
        $plans = $this->all_rate_plans($property_id);
        $public = $this->public_plan_ids($plans);
        if (array() === $public) {
            return StayDateClosures::all_closed();
        }
        $first = $dates[0];
        $last = $dates[\count($dates) - 1];
        $restrictions = $this->restrictions->find_by_property_and_date_range($property_id, $first, $last);
        $extra = self::longest_minimum_stay($restrictions) - 1;
        return $this->closures->resolve($restrictions, $plans, $type_ids, $this->nightly_rates->find_grid(new EntityId($property_id), new DateRange($first, $last->modify('+' . $extra . ' days'), self::MAX_RANGE_DAYS + $extra), $type_ids, $public), $dates, $now);
    }
    /**
     * Longest minimum stay any rule of the range sets, so the rates are read through the last night
     * that a stay from the last day must cover (AMST-38 PR 17). Search refuses stays longer than
     * {@see StaySearchService::MAX_NIGHTS}, so a longer minimum reads no further.
     *
     * @param Restriction[] $restrictions Rows of the property covering the days.
     */
    private static function longest_minimum_stay(array $restrictions): int
    {
        $nights = 1;
        foreach ($restrictions as $restriction) {
            $nights = \max($nights, (int) $restriction->get_min_los());
        }
        return \min($nights, \AmeliaStay\Application\Availability\Service\StaySearchService::MAX_NIGHTS);
    }
    /**
     * Ids of the plans guests can book; only their nightly rates are read.
     *
     * @param RatePlan[] $plans Rate plans of the property.
     *
     * @return int[]
     */
    private function public_plan_ids(array $plans): array
    {
        $ids = array();
        foreach ($plans as $plan) {
            if (null !== $plan->get_id() && $plan->is_eligible_for_public_booking()) {
                $ids[] = $plan->get_id();
            }
        }
        return $ids;
    }
    /**
     * Load a property guests can book.
     *
     * @param int $property_id Property id.
     *
     * @throws PropertyException When the property is unknown, deleted or inactive.
     */
    private function active_property(int $property_id): Property
    {
        $property = $property_id < 1 ? null : $this->properties->find_by_id(new EntityId($property_id));
        if (null === $property || LifecycleStatus::Active()->value !== (string) ($property->to_array()['status'] ?? '')) {
            throw new PropertyException('Property not found.', 'ameliastay_property_not_found', 404);
        }
        return $property;
    }
    /**
     * Confirm the requested type is an active type of the property.
     *
     * @param int $property_id           Property id.
     * @param int $accommodation_type_id Requested accommodation type.
     *
     * @throws AccommodationTypeException When the type is unknown, deleted, inactive or of another property.
     */
    private function active_type_id(int $property_id, int $accommodation_type_id): int
    {
        $type = $accommodation_type_id < 1 ? null : $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($accommodation_type_id));
        if (null === $type || LifecycleStatus::Active()->value !== (string) ($type->to_array()['status'] ?? '')) {
            throw self::invalid_accommodation_type();
        }
        return $accommodation_type_id;
    }
    /**
     * Rejection of the accommodation type filter; the message is translated at the REST boundary.
     */
    private static function invalid_accommodation_type(): AccommodationTypeException
    {
        return new AccommodationTypeException('Accommodation type not found or not available for this property.', AvailabilityReasons::INVALID_ROOM_TYPE, 422);
    }
    /**
     * Ids of every active accommodation type of the property.
     *
     * @param int $property_id Property id.
     *
     * @return int[]
     */
    private function active_type_ids(int $property_id): array
    {
        $ids = array();
        $offset = 0;
        do {
            $page = $this->accommodation_types->find_by_property(new EntityId($property_id), new AccommodationTypeQueryFilter(LifecycleStatus::Active()->value, self::LIST_PAGE_SIZE, $offset));
            foreach ($page->all() as $type) {
                if (null !== $type->id()) {
                    $ids[] = $type->id();
                }
            }
            $offset += self::LIST_PAGE_SIZE;
        } while (self::LIST_PAGE_SIZE === $page->count());
        return \array_values(\array_unique($ids));
    }
    /**
     * Every non-deleted rate plan of the property; stop-sell inheritance walks plans that are not public.
     *
     * @param int $property_id Property id.
     *
     * @return RatePlan[]
     */
    private function all_rate_plans(int $property_id): array
    {
        $plans = array();
        $offset = 0;
        do {
            $page = $this->rate_plans->find_by_property(new EntityId($property_id), new RatePlanQueryFilter(null, null, self::LIST_PAGE_SIZE, $offset));
            foreach ($page->all() as $plan) {
                $plans[] = $plan;
            }
            $offset += self::LIST_PAGE_SIZE;
        } while (self::LIST_PAGE_SIZE === $page->count());
        return $plans;
    }
}
