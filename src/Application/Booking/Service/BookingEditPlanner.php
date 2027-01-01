<?php

/**
 * Booking edit validation and change planning.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Booking\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\DTO\BookingEditPlan;
use AmeliaStay\Application\Booking\DTO\BookingEditTarget;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Service\BookingEditPolicy;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Booking\ValueObject\StayDetails;
use AmeliaStay\Domain\Booking\ValueObject\StayPricingScope;
use AmeliaStay\Domain\Booking\ValueObject\StayPricingTerms;
use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\ValueObject\EntityId;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Converts a complete target into a validated, policy-checked edit plan.
 */
final class BookingEditPlanner
{
    /**
     * @var BookingEditPolicy
     */
    private BookingEditPolicy $policy;
    /**
     * @var PropertyRepositoryInterface
     */
    private PropertyRepositoryInterface $properties;
    /**
     * @var AccommodationTypeRepositoryInterface
     */
    private AccommodationTypeRepositoryInterface $accommodation_types;
    /**
     * Stay-date validation shared with booking creation.
     *
     * @var AdminBookingStayValidator
     */
    private \AmeliaStay\Application\Booking\Service\AdminBookingStayValidator $stay_validator;
    /**
     * Constructor.
     *
     * @param BookingEditPolicy                    $policy Booking field policy.
     * @param PropertyRepositoryInterface          $properties Property lookup.
     * @param AccommodationTypeRepositoryInterface $accommodation_types Type/capacity lookup.
     */
    public function __construct(BookingEditPolicy $policy, PropertyRepositoryInterface $properties, AccommodationTypeRepositoryInterface $accommodation_types)
    {
        $this->policy = $policy;
        $this->properties = $properties;
        $this->accommodation_types = $accommodation_types;
        $this->stay_validator = new \AmeliaStay\Application\Booking\Service\AdminBookingStayValidator();
    }
    /**
     * Build a validated plan.
     *
     * @param Booking           $booking Booking aggregate.
     * @param BookingEditTarget $target  Complete requested state.
     */
    public function build(Booking $booking, BookingEditTarget $target): BookingEditPlan
    {
        $timezone = $this->property_timezone($booking->property_id);
        $check_in = $this->hotel_date($target->check_in, 'check_in');
        $check_out = $this->hotel_date($target->check_out, 'check_out');
        $stay = new StayDetails($check_in, $check_out, $target->adults, $target->children);
        $hold = \AmeliaStay\Application\Booking\Service\BookingHoldExpiryParser::parse($target->hold_expires_at);
        $current_override = $this->uniform_override($booking);
        $changed_fields = $this->changed_fields($booking, $target, $current_override);
        $scope = StayPricingTerms::of($booking->stay->check_in, $booking->stay->check_out, $booking->accommodation_type_id, $booking->rate_plan_id, $current_override, $booking->stay->adults, $booking->stay->children)->scope_of(StayPricingTerms::of($check_in, $check_out, $target->accommodation_type_id, $target->rate_plan_id, $target->nightly_rate_override_cents, $target->adults, $target->children));
        $this->assert_hold_expiry($booking, $hold, $changed_fields, new DateTimeImmutable($target->check_in, $timezone));
        $this->assert_policy($booking, $changed_fields);
        $this->assert_identifiers_and_occupancy($booking->property_id, $target);
        $this->assert_dates($booking, $stay, $timezone, $changed_fields);
        $this->assert_pricing_method($target, $scope);
        return new BookingEditPlan($target, $stay, $timezone, $hold, $changed_fields, $current_override, $scope);
    }
    /**
     * Whether a target changes a price field of a booking, without validating the target.
     *
     * It reads nothing, so it can judge the booking as read before a transaction begins.
     *
     * @param Booking           $booking Booking aggregate.
     * @param BookingEditTarget $target  Complete edit target.
     */
    public function changes_price(Booking $booking, BookingEditTarget $target): bool
    {
        $changed = $this->changed_fields($booking, $target, $this->uniform_override($booking));
        return array() !== \array_intersect($changed, BookingEditPlan::PRICE_FIELDS);
    }
    /**
     * Compare all editable target fields to persisted state.
     *
     * @param Booking           $booking          Booking aggregate.
     * @param BookingEditTarget $target           Target.
     * @param int|null          $current_override Existing uniform override.
     *
     * @return list<string>
     */
    private function changed_fields(Booking $booking, BookingEditTarget $target, ?int $current_override): array
    {
        $current = array('accommodation_type_id' => $booking->accommodation_type_id, 'accommodation_id' => $booking->calendar->accommodation_id, 'check_in' => $booking->stay->check_in->format('Y-m-d'), 'check_out' => $booking->stay->check_out->format('Y-m-d'), 'adults' => $booking->stay->adults, 'children' => $booking->stay->children, 'rate_plan_id' => $booking->rate_plan_id, 'nightly_rate_override_cents' => $current_override, 'hold_expires_at' => null !== $booking->calendar->hold_expires_at ? $booking->calendar->hold_expires_at->format('Y-m-d\TH:i:s\Z') : null, 'special_requests' => $booking->notes->special_requests(), 'admin_notes' => $booking->notes->admin_notes());
        $changed = array();
        foreach ($target->to_array() as $field => $value) {
            if ($current[$field] !== $value) {
                $changed[] = $field;
            }
        }
        return $changed;
    }
    /**
     * Enforce the field-level edit policy.
     *
     * @param Booking $booking        Booking aggregate.
     * @param array   $changed_fields Changed fields.
     *
     * @phpstan-param list<string> $changed_fields
     * @throws BookingException When editing is unavailable or a field is locked.
     */
    private function assert_policy(Booking $booking, array $changed_fields): void
    {
        $capability = $this->policy->for_booking($booking);
        if (!$capability['available']) {
            $exception = $this->exception_with_data('This booking cannot be edited.', 'ameliastay_booking_edit_unavailable', 409, array('reason' => (string) $capability['unavailable_reason']));
            throw $exception;
        }
        foreach ($changed_fields as $field) {
            if (!$this->policy->can_edit($booking, $field)) {
                $exception = $this->exception_with_data('A locked booking field was changed.', 'ameliastay_booking_edit_field_locked', 422, array('field' => $field));
                throw $exception;
            }
        }
    }
    /**
     * Validate property ownership and occupancy capacity.
     *
     * @param int               $property_id Property identifier.
     * @param BookingEditTarget $target      Edit target.
     *
     * @throws BookingException When identifiers or occupancy are invalid.
     */
    private function assert_identifiers_and_occupancy(int $property_id, BookingEditTarget $target): void
    {
        if ($target->accommodation_type_id < 1 || $target->adults < 1 || $target->children < 0) {
            throw new BookingException('Accommodation type and occupancy are invalid.', 'ameliastay_booking_invalid_field', 422);
        }
        $type = $this->accommodation_types->find_by_id(new EntityId($property_id), new EntityId($target->accommodation_type_id));
        if (null === $type) {
            throw new BookingException('Accommodation type does not belong to this property.', 'ameliastay_booking_invalid_accommodation_type', 422);
        }
        $row = $type->to_array();
        if ($target->adults > (int) $row['max_adults'] || $target->children > (int) $row['max_children'] || $target->adults + $target->children > (int) $row['max_occupancy']) {
            throw new BookingException('Guest counts exceed the accommodation type capacity.', 'ameliastay_booking_occupancy_exceeded', 422);
        }
    }
    /**
     * Validate stay dates and checked-in locks.
     *
     * @param Booking      $booking        Booking aggregate.
     * @param StayDetails  $stay           Requested stay.
     * @param DateTimeZone $timezone       Property timezone.
     * @param array        $changed_fields Changed fields.
     *
     * @phpstan-param list<string> $changed_fields
     * @throws BookingException When dates are invalid.
     */
    private function assert_dates(Booking $booking, StayDetails $stay, DateTimeZone $timezone, array $changed_fields): void
    {
        if ($stay->check_out <= $stay->check_in) {
            throw new BookingException('Check-out must be after check-in.', 'ameliastay_booking_invalid_dates', 422);
        }
        if (BookingStatus::CheckedIn() === $booking->status) {
            if ($stay->check_in->format('Y-m-d') !== $booking->stay->check_in->format('Y-m-d')) {
                throw new BookingException('The check-in date of a checked-in booking cannot be changed.', 'ameliastay_booking_edit_field_locked', 422, array('field' => 'check_in'));
            }
            return;
        }
        if (array() !== \array_intersect($changed_fields, array('check_in', 'check_out'))) {
            $this->stay_validator->validate($stay->check_in, $stay->check_out, $timezone->getName());
        }
    }
    /**
     * Validate tentative hold expiry.
     *
     * @param Booking                $booking        Booking aggregate.
     * @param DateTimeImmutable|null $hold           Requested hold expiry.
     * @param array                  $changed_fields Changed fields.
     * @param DateTimeImmutable      $arrival Property-local arrival midnight.
     *
     * @phpstan-param list<string> $changed_fields
     * @throws BookingException When hold expiry is invalid.
     */
    private function assert_hold_expiry(Booking $booking, ?DateTimeImmutable $hold, array $changed_fields, DateTimeImmutable $arrival): void
    {
        $stay_changed = BookingStatus::Tentative() === $booking->status && array() !== array_intersect($changed_fields, array('check_in', 'check_out'));
        if (!in_array('hold_expires_at', $changed_fields, \true) && (!$stay_changed || null === $hold)) {
            return;
        }
        if (BookingStatus::Tentative() !== $booking->status) {
            throw new BookingException('Hold expiry can only be changed for tentative bookings.', 'ameliastay_booking_hold_expiry_status_locked', 422);
        }
        if (null !== $hold && ($hold <= new DateTimeImmutable('now', new DateTimeZone('UTC')) || $hold >= $arrival)) {
            throw new BookingException('Tentative hold expiry must be in the future and before the check-in date.', 'ameliastay_booking_invalid_hold_expiry', 422);
        }
    }
    /**
     * Validate pricing method exclusivity for repricing.
     *
     * An edit that keeps the stored accommodation price prices no nights, so it needs no method.
     *
     * @param BookingEditTarget $target Edit target.
     * @param StayPricingScope  $scope  What the edit does to the stored price.
     *
     * @throws BookingException When no single pricing method is selected.
     */
    private function assert_pricing_method(BookingEditTarget $target, StayPricingScope $scope): void
    {
        if (StayPricingScope::Repricing() !== $scope) {
            return;
        }
        $has_plan = null !== $target->rate_plan_id && $target->rate_plan_id > 0;
        $has_override = null !== $target->nightly_rate_override_cents && $target->nightly_rate_override_cents > 0;
        if ($has_plan === $has_override) {
            throw new BookingException('Choose either a rate plan or a flat nightly override.', 'ameliastay_booking_edit_pricing_method_required', 422);
        }
    }
    /**
     * Detect a uniform legacy nightly override.
     *
     * @param Booking $booking Booking aggregate.
     */
    private function uniform_override(Booking $booking): ?int
    {
        if (null !== $booking->rate_plan_id || 0 === $booking->items->count()) {
            return null;
        }
        $amounts = array();
        foreach ($booking->items as $item) {
            $amounts[$item->rate_amount_cents] = \true;
        }
        return 1 === \count($amounts) ? (int) \array_key_first($amounts) : null;
    }
    /**
     * Resolve a property's valid timezone.
     *
     * @param int $property_id Property identifier.
     *
     * @throws BookingException When the timezone is invalid.
     */
    private function property_timezone(int $property_id): DateTimeZone
    {
        $property = $this->properties->find_by_id(new EntityId($property_id));
        $row = null !== $property ? $property->to_array() : array();
        $timezone = \is_string($row['timezone'] ?? null) ? $row['timezone'] : '';
        try {
            return new DateTimeZone($timezone);
        } catch (\Throwable $exception) {
            throw new BookingException('The property timezone is invalid.', 'ameliastay_property_timezone_invalid', 422, array());
        }
    }
    /**
     * Parse a hotel-local date.
     *
     * @param string $value Date value.
     * @param string $field Request field.
     *
     * @throws BookingException When the date is invalid.
     */
    private function hotel_date(string $value, string $field): DateTimeImmutable
    {
        return \AmeliaStay\Application\Booking\Service\AdminBookingStayValidator::parse_hotel_date($value, $field);
    }
    /**
     * Build an application exception carrying structured boundary context.
     *
     * @param string              $message Message key text.
     * @param string              $code    Machine-readable code.
     * @param int                 $status  HTTP status.
     * @param array<string,mixed> $data    Structured context.
     */
    private function exception_with_data(string $message, string $code, int $status, array $data): BookingException
    {
        return new BookingException($message, $code, $status, $data);
    }
}
