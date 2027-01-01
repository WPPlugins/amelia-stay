<?php

/**
 * Builds per-day remaining inventory for a calendar window (no restriction rules).
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Availability\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Availability\Repository\AvailabilityRepositoryInterface;
use AmeliaStay\Domain\Availability\ValueObject\DateAvailabilityMap;
use AmeliaStay\Domain\Availability\ValueObject\DayAvailability;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Stateless collaborator used by {@see AvailabilityEngine::check_range()}.
 */
final class RangeDayAvailabilityMapBuilder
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
     * Shared nightly consumption source.
     *
     * @var NightlyInventoryLedger
     */
    private \AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger $ledger;
    /**
     * Constructor.
     *
     * @param AvailabilityRepositoryInterface      $availability   Inventory queries.
     * @param RatePlanRepositoryInterface          $rate_plans     Plan lookup for scoped range.
     * @param AccommodationTypeRepositoryInterface $accommodation_types     Accommodation type + buffer.
     * @param ClockProviderInterface               $clock_provider Now for lock overlap.
     */
    public function __construct(AvailabilityRepositoryInterface $availability, RatePlanRepositoryInterface $rate_plans, AccommodationTypeRepositoryInterface $accommodation_types, ClockProviderInterface $clock_provider)
    {
        $this->rate_plans = $rate_plans;
        $this->accommodation_types = $accommodation_types;
        $this->ledger = new \AmeliaStay\Domain\Availability\Service\NightlyInventoryLedger($availability, $clock_provider);
    }
    /**
     * Per-day sellable remainder for the inclusive date span.
     *
     * @param int               $property_id  Property id.
     * @param int               $accommodation_type_id Accommodation type id.
     * @param int|null          $rate_plan_id When set, plan must belong to the property and be active/public.
     * @param DateTimeImmutable $from         Range start (inclusive).
     * @param DateTimeImmutable $to           Range end (inclusive).
     */
    public function build(int $property_id, int $accommodation_type_id, ?int $rate_plan_id, DateTimeImmutable $from, DateTimeImmutable $to): DateAvailabilityMap
    {
        $empty_for_plan = $this->empty_map_if_rate_plan_invalid($property_id, $rate_plan_id);
        if (null !== $empty_for_plan) {
            return $empty_for_plan;
        }
        $from_day = $this->date_only_utc($from);
        $to_day = $this->date_only_utc($to);
        if ($from_day > $to_day) {
            return new DateAvailabilityMap(array());
        }
        $rt_row = $this->active_accommodation_row_or_null($property_id, $accommodation_type_id);
        if (null === $rt_row) {
            return new DateAvailabilityMap(array());
        }
        $snapshot = $this->ledger->snapshot($property_id, $accommodation_type_id, $from_day, $to_day, (int) ($rt_row['buffer_nights_before'] ?? 0), (int) ($rt_row['buffer_nights_after'] ?? 0));
        $entries = array();
        $cursor = $from_day;
        while ($cursor <= $to_day) {
            $key = $cursor->format('Y-m-d');
            $remain = $snapshot->remaining_on($key);
            $entries[$key] = new DayAvailability($remain > 0, \max(0, $remain));
            $cursor = $cursor->add(new DateInterval('P1D'));
        }
        return new DateAvailabilityMap($entries);
    }
    /**
     * When a rate plan id is provided, require a valid public plan or return an empty map.
     *
     * @param int      $property_id  Property id.
     * @param int|null $rate_plan_id Optional plan filter.
     *
     * @return DateAvailabilityMap|null Null when the caller should continue.
     */
    private function empty_map_if_rate_plan_invalid(int $property_id, ?int $rate_plan_id): ?DateAvailabilityMap
    {
        if (null === $rate_plan_id || $rate_plan_id <= 0) {
            return null;
        }
        $rate_plan = $this->rate_plans->find_by_id(new EntityId($rate_plan_id));
        if (null === $rate_plan || $rate_plan->get_id() !== $rate_plan_id || $rate_plan->get_property_id() !== $property_id || !$rate_plan->is_eligible_for_public_booking()) {
            return new DateAvailabilityMap(array());
        }
        return null;
    }
    /**
     * Active accommodation type row for the property or null.
     *
     * @param int $property_id  Property id.
     * @param int $accommodation_type_id Accommodation type id.
     *
     * @return array<string, mixed>|null
     */
    private function active_accommodation_row_or_null(int $property_id, int $accommodation_type_id): ?array
    {
        if ($accommodation_type_id < 1) {
            return null;
        }
        $accommodation_type = $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($accommodation_type_id));
        if (null === $accommodation_type) {
            return null;
        }
        $rt_row = $accommodation_type->to_array();
        if (LifecycleStatus::Active()->value !== (string) ($rt_row['status'] ?? '')) {
            return null;
        }
        return $rt_row;
    }
    /**
     * Normalize to UTC midnight.
     *
     * @param DateTimeImmutable $dt Instant.
     */
    private function date_only_utc(DateTimeImmutable $dt): DateTimeImmutable
    {
        return $dt->setTimezone(new DateTimeZone('UTC'))->setTime(0, 0, 0);
    }
}
