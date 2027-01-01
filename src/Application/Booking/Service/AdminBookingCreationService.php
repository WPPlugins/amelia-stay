<?php

/**
 * Validates admin booking commands before transactional creation.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\AdminBookingCommand;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationServicePeriodRepositoryInterface;
use AmeliaStay\Domain\Accommodation\ValueObject\ServiceStatus;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Service\BookingAssignmentPolicy;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Availability\Port\ExternalBlockReaderInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Thin orchestrator for manual admin bookings.
 */
class AdminBookingCreationService
{
    /**
     * @var ExternalBlockReaderInterface
     */
    private ExternalBlockReaderInterface $blocks;
    /**
     * Core creation workflow.
     *
     * @var BookingCreationService
     */
    private \AmeliaStay\Application\Booking\Service\BookingCreationService $creation;
    /**
     * Physical accommodation reads.
     *
     * @var AccommodationRepositoryInterface|null
     */
    private ?AccommodationRepositoryInterface $accommodations;
    /**
     * OOO/OOS persistence.
     *
     * @var AccommodationServicePeriodRepositoryInterface|null
     */
    private ?AccommodationServicePeriodRepositoryInterface $service_periods;
    /**
     * Booking collision reads.
     *
     * @var BookingRepositoryInterface|null
     */
    private ?BookingRepositoryInterface $bookings;
    /**
     * Property timezone lookup.
     *
     * @var PropertyRepositoryInterface|null
     */
    private ?PropertyRepositoryInterface $properties;
    /**
     * Shared date validator.
     *
     * @var AdminBookingStayValidator
     */
    private \AmeliaStay\Application\Booking\Service\AdminBookingStayValidator $stay_validator;
    /**
     * Constructor.
     *
     * @param BookingCreationService                             $creation        Booking creation service.
     * @param ExternalBlockReaderInterface                       $blocks Fixed-room occupancy.
     * @param AccommodationRepositoryInterface|null              $accommodations Physical rooms.
     * @param AccommodationServicePeriodRepositoryInterface|null $service_periods OOO/OOS periods.
     * @param BookingRepositoryInterface|null                    $bookings        Booking collision reads.
     * @param PropertyRepositoryInterface|null                   $properties      Property timezone reads.
     */
    public function __construct(\AmeliaStay\Application\Booking\Service\BookingCreationService $creation, ExternalBlockReaderInterface $blocks, ?AccommodationRepositoryInterface $accommodations = null, ?AccommodationServicePeriodRepositoryInterface $service_periods = null, ?BookingRepositoryInterface $bookings = null, ?PropertyRepositoryInterface $properties = null)
    {
        $this->blocks = $blocks;
        $this->creation = $creation;
        $this->accommodations = $accommodations;
        $this->service_periods = $service_periods;
        $this->bookings = $bookings;
        $this->properties = $properties;
        $this->stay_validator = new \AmeliaStay\Application\Booking\Service\AdminBookingStayValidator();
        $this->creation->set_admin_assignment_guard(array($this, 'validate_assignment_in_transaction'));
    }
    /**
     * Validate an optional physical-room assignment for a read-only preview.
     *
     * @param int               $property_id          Property scope.
     * @param int               $accommodation_type_id Accommodation type scope.
     * @param int|null          $accommodation_id     Optional physical accommodation.
     * @param DateTimeImmutable $check_in             Inclusive arrival date.
     * @param DateTimeImmutable $check_out            Exclusive departure date.
     *
     * @return array<int, array{code:string,message:string}> Non-blocking OOS warnings.
     *
     * @throws BookingException When room ownership, OOO, or assigned overlap fails.
     */
    public function validate_preview_assignment(int $property_id, int $accommodation_type_id, ?int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out): array
    {
        if (null === $accommodation_id) {
            return array();
        }
        $this->assert_assignment_scope($property_id, $accommodation_type_id, $accommodation_id, $check_in, $check_out);
        $this->assert_no_assigned_overlap($property_id, $accommodation_id, $check_in, $check_out);
        return $this->service_warnings($property_id, $accommodation_id, $check_in, $check_out);
    }
    /**
     * Create a confirmed admin booking after validation.
     *
     * @param AdminBookingCommand $cmd           Command payload.
     * @param int                 $actor_user_id Acting WordPress user id.
     *
     * @return Booking Persisted booking.
     *
     * @throws BookingException When validation fails.
     */
    public function create(AdminBookingCommand $cmd, int $actor_user_id): Booking
    {
        $this->assert_valid($cmd);
        $this->assert_accommodation_assignment($cmd);
        return $this->creation->create_from_admin($cmd, $actor_user_id);
    }
    /**
     * Return staff-only advisories for the saved physical-room assignment.
     *
     * @param Booking $booking Persisted booking.
     *
     * @return array<int, array{code: string, message: string}>
     */
    public function assignment_warnings(Booking $booking): array
    {
        if (null === $booking->calendar->accommodation_id) {
            return array();
        }
        return $this->service_warnings($booking->property_id, $booking->calendar->accommodation_id, $booking->stay->check_in, $booking->stay->check_out);
    }
    /**
     * Repeat assignment checks under a row lock inside the booking transaction.
     *
     * @param AdminBookingCommand $cmd Command.
     *
     * @throws BookingException When assignment is invalid or collides.
     */
    public function validate_assignment_in_transaction(AdminBookingCommand $cmd): void
    {
        $accommodation_id = $cmd->stay->accommodation_id;
        if (null === $accommodation_id) {
            return;
        }
        if (null !== $this->service_periods) {
            $this->service_periods->lock_accommodation($cmd->stay->property_id, $accommodation_id);
        }
        $this->assert_accommodation_assignment($cmd);
        $this->assert_no_assigned_overlap($cmd->stay->property_id, $accommodation_id, $cmd->stay->check_in, $cmd->stay->check_out);
    }
    /**
     * Validate command fields before hitting the engine.
     *
     * @param AdminBookingCommand $cmd Command.
     *
     * @throws BookingException When invalid.
     */
    private function assert_valid(AdminBookingCommand $cmd): void
    {
        $this->assert_admin_booking_identifiers($cmd);
        $this->assert_admin_booking_guest_counts($cmd);
        $this->assert_admin_booking_rate_plan_or_override($cmd);
        $this->assert_admin_booking_dates($cmd);
        $this->assert_tentative_expiry($cmd);
    }
    /**
     * Validate optional tentative expiry.
     *
     * @param AdminBookingCommand $cmd Command.
     *
     * @throws BookingException When expiry is invalid.
     */
    private function assert_tentative_expiry(AdminBookingCommand $cmd): void
    {
        if (null === $cmd->hold_expires_at) {
            return;
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $property = ($nullsafeVariable1 = $this->properties) ? $nullsafeVariable1->find_by_id(new EntityId($cmd->stay->property_id)) : null;
        $row = null !== $property ? $property->to_array() : array();
        $arrival = new DateTimeImmutable($cmd->stay->check_in->format('Y-m-d'), new DateTimeZone($row['timezone'] ?? 'UTC'));
        if ('tentative' !== $cmd->initial_status || $cmd->hold_expires_at <= $now || $cmd->hold_expires_at >= $arrival) {
            throw new BookingException(\esc_html__('Tentative hold expiry must be in the future and before the check-in date.', 'amelia-stay'), 'ameliastay_booking_invalid_hold_expiry', 422);
        }
    }
    /**
     * Validate that an optional room belongs to the requested property and type and is not OOO.
     *
     * @param AdminBookingCommand $cmd Command.
     *
     * @throws BookingException When room scope or operational status is invalid.
     */
    private function assert_accommodation_assignment(AdminBookingCommand $cmd): void
    {
        $accommodation_id = $cmd->stay->accommodation_id;
        if (null === $accommodation_id) {
            return;
        }
        $this->assert_assignment_scope($cmd->stay->property_id, $cmd->stay->accommodation_type_id, $accommodation_id, $cmd->stay->check_in, $cmd->stay->check_out);
    }
    /**
     * Validate room ownership and OOO state.
     *
     * @param int               $property_id          Property scope.
     * @param int               $accommodation_type_id Accommodation type scope.
     * @param int               $accommodation_id     Physical accommodation.
     * @param DateTimeImmutable $check_in             Inclusive arrival date.
     * @param DateTimeImmutable $check_out            Exclusive departure date.
     *
     * @throws BookingException When assignment scope or OOO state is invalid.
     */
    private function assert_assignment_scope(int $property_id, int $accommodation_type_id, int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out): void
    {
        if (null === $this->accommodations) {
            $this->assert_no_external_block($property_id, $accommodation_id, $check_in, $check_out);
            return;
        }
        $accommodation = $this->accommodations->find_by_id(new EntityId($accommodation_id));
        $row = null !== $accommodation ? $accommodation->to_array() : array();
        if (null === $accommodation || (int) ($row['property_id'] ?? 0) !== $property_id || (int) ($row['accommodation_type_id'] ?? 0) !== $accommodation_type_id) {
            throw new BookingException(\esc_html__('Accommodation does not belong to the selected property and type.', 'amelia-stay'), 'ameliastay_booking_invalid_accommodation', 422);
        }
        if (null !== $this->service_periods && $this->service_periods->has_status_for_range($property_id, $accommodation_id, ServiceStatus::OutOfOrder(), $check_in, $check_out)) {
            throw new BookingException(\esc_html__('The selected accommodation is out of order for these dates.', 'amelia-stay'), 'ameliastay_booking_accommodation_out_of_order', 409, array('violations' => array(array('code' => 'ameliastay_booking_accommodation_out_of_order', 'stay_date' => \esc_attr($check_in->format('Y-m-d')), 'detail' => array('accommodation_id' => \absint($accommodation_id))))));
        }
        $this->assert_no_external_block($property_id, $accommodation_id, $check_in, $check_out);
    }
    /**
     * Refuse an external room block with the shared policy reason.
     *
     * @param int               $property_id Property scope.
     * @param int               $accommodation_id Room id.
     * @param DateTimeImmutable $check_in Inclusive arrival.
     * @param DateTimeImmutable $check_out Exclusive departure.
     */
    private function assert_no_external_block(int $property_id, int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out): void
    {
        $blocks = $this->blocks->find_room_blocks_for_range($property_id, array($accommodation_id), $check_in->format('Y-m-d'), $check_out->format('Y-m-d'));
        $policy = new BookingAssignmentPolicy();
        $policy->assert_assignable($policy->evaluate(\false, \false, \false, array() !== $blocks, $blocks));
    }
    /**
     * Reject a physical room already assigned for the requested stay.
     *
     * @param int               $property_id      Property scope.
     * @param int               $accommodation_id Physical accommodation.
     * @param DateTimeImmutable $check_in         Inclusive arrival date.
     * @param DateTimeImmutable $check_out        Exclusive departure date.
     *
     * @throws BookingException When a room overlap exists.
     */
    private function assert_no_assigned_overlap(int $property_id, int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out): void
    {
        if (null === $this->bookings || !$this->bookings->has_assigned_overlap($property_id, $accommodation_id, $check_in, $check_out)) {
            return;
        }
        throw new BookingException(\esc_html__('The accommodation already has an assigned booking for these dates.', 'amelia-stay'), 'ameliastay_booking_assignment_conflict', 409, array('violations' => array(array('code' => 'ameliastay_booking_assignment_conflict', 'stay_date' => \esc_attr($check_in->format('Y-m-d')), 'detail' => array('accommodation_id' => \absint($accommodation_id))))));
    }
    /**
     * Return OOS warnings for one assigned room and date range.
     *
     * @param int               $property_id      Property scope.
     * @param int               $accommodation_id Physical accommodation.
     * @param DateTimeImmutable $check_in         Inclusive arrival date.
     * @param DateTimeImmutable $check_out        Exclusive departure date.
     *
     * @return array<int, array{code:string,message:string}>
     */
    private function service_warnings(int $property_id, int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out): array
    {
        if (null === $this->service_periods || !$this->service_periods->has_status_for_range($property_id, $accommodation_id, ServiceStatus::OutOfService(), $check_in, $check_out)) {
            return array();
        }
        return array(array('code' => 'ameliastay_accommodation_out_of_service', 'message' => \esc_html__('The accommodation is out of service but remains sellable.', 'amelia-stay')));
    }
    /**
     * Ensures property and accommodation identifiers are present.
     *
     * @param AdminBookingCommand $cmd Command.
     *
     * @throws BookingException When invalid.
     */
    private function assert_admin_booking_identifiers(AdminBookingCommand $cmd): void
    {
        if ($cmd->stay->property_id < 1 || $cmd->stay->accommodation_type_id < 1) {
            throw new BookingException(\esc_html__('Missing required booking fields.', 'amelia-stay'), 'ameliastay_booking_validation_failed', 422);
        }
    }
    /**
     * Ensures guest counts are valid.
     *
     * @param AdminBookingCommand $cmd Command.
     *
     * @throws BookingException When invalid.
     */
    private function assert_admin_booking_guest_counts(AdminBookingCommand $cmd): void
    {
        if ($cmd->stay->adults < 1 || $cmd->stay->children < 0) {
            throw new BookingException(\esc_html__('Invalid guest counts.', 'amelia-stay'), 'ameliastay_booking_validation_failed', 422);
        }
    }
    /**
     * Ensures either a rate plan or nightly override is provided.
     *
     * @param AdminBookingCommand $cmd Command.
     *
     * @throws BookingException When invalid.
     */
    private function assert_admin_booking_rate_plan_or_override(AdminBookingCommand $cmd): void
    {
        if (null !== $cmd->stay->nightly_rate_override_cents && $cmd->stay->nightly_rate_override_cents <= 0) {
            throw new BookingException(\esc_html__('Nightly rate override must be a positive amount.', 'amelia-stay'), 'ameliastay_booking_invalid_nightly_override', 422);
        }
        if (!$cmd->stay->uses_nightly_override() && (null === $cmd->stay->rate_plan_id || $cmd->stay->rate_plan_id < 1)) {
            throw new BookingException(\esc_html__('rate_plan_id is required unless nightly_rate_override_cents is set.', 'amelia-stay'), 'ameliastay_booking_validation_failed', 422);
        }
    }
    /**
     * Ensures stay dates are acceptable for admin bookings.
     *
     * @param AdminBookingCommand $cmd Command.
     *
     * @throws BookingException When invalid.
     */
    private function assert_admin_booking_dates(AdminBookingCommand $cmd): void
    {
        $timezone = 'UTC';
        if (null !== $this->properties) {
            $property = $this->properties->find_by_id(new EntityId($cmd->stay->property_id));
            $row = null !== $property ? $property->to_array() : array();
            $timezone = \is_string($row['timezone'] ?? null) ? $row['timezone'] : $timezone;
        }
        $this->stay_validator->validate($cmd->stay->check_in, $cmd->stay->check_out, $timezone);
    }
}
