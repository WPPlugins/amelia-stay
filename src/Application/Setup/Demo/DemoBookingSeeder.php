<?php

/**
 * Creates the demo bookings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Setup\Demo;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\AdminBookingCommand;
use AmeliaStay\Application\Booking\Command\AdminBookingMetaSection;
use AmeliaStay\Application\Booking\Command\AdminBookingStaySection;
use AmeliaStay\Application\Booking\Service\AdminBookingCreationService;
use AmeliaStay\Application\Booking\Service\BookingCancellationService;
use AmeliaStay\Application\Booking\Service\BookingStatusTransitionService;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationQueryFilter;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeQueryFilter;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Booking\ValueObject\BookingSource;
use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Guest\Entity\GuestData;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanQueryFilter;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeZone;
/**
 * Runs a {@see DemoBookingPlanner} plan (the built-in one or a demo site's) through the same
 * services the admin booking form uses, so every booking is priced, audited and assigned like a
 * real one. A stay that cannot be created
 * (a date rule, a full house) is skipped: the demo is for looking around, not an exact fixture.
 */
final class DemoBookingSeeder implements \AmeliaStay\Application\Setup\Demo\DemoBookingSeederInterface
{
    /**
     * @var AdminBookingCreationService
     * @readonly
     */
    private AdminBookingCreationService $creation;
    /**
     * @var BookingCancellationService
     * @readonly
     */
    private BookingCancellationService $cancellation;
    /**
     * @var BookingStatusTransitionService
     * @readonly
     */
    private BookingStatusTransitionService $transitions;
    /**
     * @var AccommodationTypeRepositoryInterface
     * @readonly
     */
    private AccommodationTypeRepositoryInterface $types;
    /**
     * @var ClockProviderInterface
     * @readonly
     */
    private ClockProviderInterface $clock;
    /**
     * @var RatePlanRepositoryInterface
     * @readonly
     */
    private RatePlanRepositoryInterface $rate_plans;
    /**
     * @var AccommodationRepositoryInterface
     * @readonly
     */
    private AccommodationRepositoryInterface $units;
    /**
     * Constructor.
     *
     * @param AdminBookingCreationService          $creation     Admin booking creation.
     * @param BookingCancellationService           $cancellation Cancellation.
     * @param BookingStatusTransitionService       $transitions  Check-in.
     * @param AccommodationTypeRepositoryInterface $types        Room types of the demo property.
     * @param ClockProviderInterface               $clock        Today.
     * @param RatePlanRepositoryInterface          $rate_plans   Rate plans of the demo property.
     * @param AccommodationRepositoryInterface     $units        Units of the demo property.
     */
    public function __construct(AdminBookingCreationService $creation, BookingCancellationService $cancellation, BookingStatusTransitionService $transitions, AccommodationTypeRepositoryInterface $types, ClockProviderInterface $clock, RatePlanRepositoryInterface $rate_plans, AccommodationRepositoryInterface $units)
    {
        $this->creation = $creation;
        $this->cancellation = $cancellation;
        $this->transitions = $transitions;
        $this->types = $types;
        $this->clock = $clock;
        $this->rate_plans = $rate_plans;
        $this->units = $units;
    }
    /**
     * {@inheritDoc}
     *
     * @param int    $property_id   Demo property.
     * @param string $currency      Its currency.
     * @param string $timezone      Its time zone (today is the property's today).
     * @param int    $actor_user_id Who installs the demo.
     *
     * @return array{booking_ids:list<int>,guest_ids:list<int>}
     */
    public function seed(int $property_id, string $currency, string $timezone, int $actor_user_id): array
    {
        return $this->seed_plan($property_id, $currency, $timezone, $actor_user_id, \AmeliaStay\Application\Setup\Demo\DemoBookingPlanner::rows());
    }
    /**
     * {@inheritDoc}
     *
     * @param int                     $property_id   Property.
     * @param string                  $currency      Its currency.
     * @param string                  $timezone      Its time zone (today is the property's today).
     * @param int                     $actor_user_id Who seeds the bookings.
     * @param array<int|string,mixed> $rows          Plan rows.
     *
     * @return array{booking_ids:list<int>,guest_ids:list<int>}
     */
    public function seed_plan(int $property_id, string $currency, string $timezone, int $actor_user_id, array $rows): array
    {
        // Checked before anything is created: a malformed plan creates nothing.
        $rows = \AmeliaStay\Application\Setup\Demo\DemoBookingPlanner::validate($rows);
        $type_ids = $this->type_ids($property_id);
        $rate_plan = $this->base_rate_plan_id($property_id);
        // The property's date: in a zone ahead of UTC its today is already UTC's tomorrow.
        $local = $this->clock->now()->setTimezone(new DateTimeZone($timezone))->format('Y-m-d');
        $today = new \DateTimeImmutable($local, new DateTimeZone('UTC'));
        $bookings = array();
        $guests = array();
        if (array() === $type_ids || null === $rate_plan) {
            return array('booking_ids' => array(), 'guest_ids' => array());
        }
        $used = array();
        foreach (\AmeliaStay\Application\Setup\Demo\DemoBookingPlanner::stays($today, $rows) as $stay) {
            $type_id = $type_ids[$stay['type'] % count($type_ids)];
            $unit_id = $this->next_unit($type_id, $used[$type_id] ?? 0);
            $used[$type_id] = ($used[$type_id] ?? 0) + 1;
            $stay['unit_id'] = $unit_id;
            $booking = $this->create($property_id, $type_id, $rate_plan, $currency, $stay, $actor_user_id);
            if (null === $booking) {
                continue;
            }
            $bookings[] = $booking['id'];
            $guests[$booking['guest_id']] = \true;
            $this->settle($booking['id'], $property_id, $stay['outcome'], $actor_user_id);
        }
        return array('booking_ids' => $bookings, 'guest_ids' => array_map('intval', array_keys($guests)));
    }
    /**
     * The demo property's room type ids, in catalog order.
     *
     * @param int $property_id Property.
     *
     * @return list<int>
     */
    private function type_ids(int $property_id): array
    {
        $ids = array();
        foreach ($this->types->find_by_property(new EntityId($property_id), new AccommodationTypeQueryFilter(null, 50))->all() as $type) {
            if (null !== $type->id()) {
                $ids[] = $type->id();
            }
        }
        return $ids;
    }
    /**
     * A unit of the type for the n-th demo stay of that type: each stay gets its own unit (wrapping
     * when the type has fewer), so the stays are assigned and can be checked in. Null when the type
     * has no unit; the stay is then left unassigned.
     *
     * @param int $type_id Room type.
     * @param int $nth     How many stays of the type came before.
     */
    private function next_unit(int $type_id, int $nth): ?int
    {
        $units = $this->units->find_by_accommodation_type(new EntityId($type_id), new AccommodationQueryFilter(null, null, null, $type_id, 50))->all();
        if (array() === $units) {
            return null;
        }
        return $units[$nth % count($units)]->id();
    }
    /**
     * The demo property's base rate plan (the one no other plan derives from), which every demo
     * booking is priced on: the admin booking form needs one.
     *
     * @param int $property_id Property.
     */
    private function base_rate_plan_id(int $property_id): ?int
    {
        foreach ($this->rate_plans->find_by_property(new EntityId($property_id), new RatePlanQueryFilter(null, null, 50))->all() as $plan) {
            if (null === $plan->get_parent_rate_plan_id() && null !== $plan->get_id()) {
                return $plan->get_id();
            }
        }
        return null;
    }
    /**
     * One confirmed booking, or null when the stay cannot be taken.
     *
     * @param int                 $property_id   Property.
     * @param int                 $type_id       Room type.
     * @param int                 $rate_plan_id  Rate plan.
     * @param string              $currency      Currency.
     * @param array<string,mixed> $stay          Planned stay.
     * @param int                 $actor_user_id Actor.
     *
     * @return array{id:int,guest_id:int}|null
     */
    private function create(int $property_id, int $type_id, int $rate_plan_id, string $currency, array $stay, int $actor_user_id): ?array
    {
        $command = new AdminBookingCommand(new AdminBookingStaySection($property_id, $type_id, $stay['check_in'], $stay['check_out'], (int) $stay['adults'], (int) $stay['children'], $rate_plan_id, null, $stay['unit_id']), new GuestData((string) $stay['first_name'], (string) $stay['last_name'], (string) $stay['email']), new AdminBookingMetaSection(BookingSource::Manual(), $currency, null, \__('Demo booking', 'amelia-stay')));
        try {
            $booking = $this->creation->create($command, $actor_user_id);
        } catch (DomainException $exception) {
            unset($exception);
            return null;
        }
        return null === $booking->id ? null : array('id' => $booking->id, 'guest_id' => $booking->guest_id);
    }
    /**
     * Cancel or check in the booking as planned; a refused transition leaves it confirmed.
     *
     * @param int    $booking_id    Booking.
     * @param int    $property_id   Property.
     * @param string $outcome       Planned outcome.
     * @param int    $actor_user_id Actor.
     */
    private function settle(int $booking_id, int $property_id, string $outcome, int $actor_user_id): void
    {
        try {
            if (\AmeliaStay\Application\Setup\Demo\DemoBookingPlanner::OUTCOME_CANCELLED === $outcome) {
                $this->cancellation->cancel($booking_id, $property_id, \__('Change of plans', 'amelia-stay'), \true, $actor_user_id);
            } elseif (\AmeliaStay\Application\Setup\Demo\DemoBookingPlanner::OUTCOME_CHECKED_IN === $outcome) {
                $this->transitions->check_in($booking_id, $property_id, $actor_user_id, \true);
            }
        } catch (DomainException $exception) {
            unset($exception);
        }
    }
}
