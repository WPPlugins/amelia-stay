<?php

/**
 * Booking aggregate root.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Booking\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\BookingFinancials;
use AmeliaStay\Domain\Booking\ValueObject\BookingCalendarState;
use AmeliaStay\Domain\Booking\ValueObject\BookingItemCollection;
use AmeliaStay\Domain\Booking\ValueObject\BookingNotes;
use AmeliaStay\Domain\Booking\ValueObject\BookingSnapshots;
use AmeliaStay\Domain\Booking\ValueObject\BookingSource;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Booking\ValueObject\BookingTimestamps;
use AmeliaStay\Domain\Booking\ValueObject\StayDetails;
use AmeliaStay\Domain\Exception\BookingException;
use DateTimeImmutable;
/**
 * Core transactional entity for a guest stay.
 *
 * Properties are public for read access; mutation is controlled through
 * explicit methods (confirm, cancel, fill_financial).
 */
final class Booking
{
    /**
     * Primary key (null until persisted).
     *
     * @var int|null
     */
    public ?int $id;
    /**
     * Human-readable reference (AS-YYYYMMDD-NNN).
     *
     * @var string
     */
    public string $booking_number;
    /**
     * FK to amst_properties.
     *
     * @var int
     */
    public int $property_id;
    /**
     * FK to amst_accommodation_types.
     *
     * @var int
     */
    public int $accommodation_type_id;
    /**
     * FK to amst_guests.
     *
     * @var int
     */
    public int $guest_id;
    /**
     * FK to amst_rate_plans (NULL for manual override).
     *
     * @var int|null
     */
    public ?int $rate_plan_id;
    /**
     * Stay dates and occupancy.
     *
     * @var StayDetails
     */
    public StayDetails $stay;
    /**
     * Current lifecycle status.
     *
     * @var BookingStatus
     */
    public BookingStatus $status;
    /**
     * Calendar assignment and hold state.
     *
     * @var BookingCalendarState
     */
    public BookingCalendarState $calendar;
    /**
     * Origination channel.
     *
     * @var BookingSource
     */
    public BookingSource $source;
    /**
     * Financial totals and currency.
     *
     * @var BookingFinancials
     */
    public BookingFinancials $financials;
    /**
     * Guest and internal notes.
     *
     * @var BookingNotes
     */
    public BookingNotes $notes;
    /**
     * Frozen finance snapshots.
     *
     * @var BookingSnapshots
     */
    public BookingSnapshots $snapshots;
    /**
     * Per-night rate lines.
     *
     * @var BookingItemCollection
     */
    public BookingItemCollection $items;
    /**
     * Lifecycle timestamps (confirmed, cancelled, created, updated).
     *
     * @var BookingTimestamps
     */
    public BookingTimestamps $timestamps;
    /**
     * Private constructor — use factories.
     */
    private function __construct()
    {
    }
    /**
     * Factory for a new booking (not yet persisted).
     *
     * @param string        $booking_number Generated reference.
     * @param int           $property_id    Property scope.
     * @param int           $accommodation_type_id   Accommodation type booked.
     * @param int           $guest_id       Guest identity.
     * @param int|null      $rate_plan_id   Rate plan (nullable).
     * @param StayDetails   $stay           Stay dates and occupancy.
     * @param BookingSource $source         Channel.
     *
     * @return self
     */
    public static function create(string $booking_number, int $property_id, int $accommodation_type_id, int $guest_id, ?int $rate_plan_id, StayDetails $stay, BookingSource $source): self
    {
        $now = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $booking = new self();
        $booking->id = null;
        $booking->booking_number = $booking_number;
        $booking->property_id = $property_id;
        $booking->accommodation_type_id = $accommodation_type_id;
        $booking->guest_id = $guest_id;
        $booking->rate_plan_id = $rate_plan_id;
        $booking->stay = $stay;
        $booking->status = BookingStatus::pending();
        $booking->calendar = new BookingCalendarState();
        $booking->source = $source;
        $booking->financials = new BookingFinancials(0, 0, 0, 0, 'USD');
        $booking->notes = new BookingNotes(null, null);
        $booking->snapshots = new BookingSnapshots();
        $booking->items = new BookingItemCollection(array());
        $booking->timestamps = new BookingTimestamps(null, null, $now, $now);
        return $booking;
    }
    /**
     * Populate financial and textual fields after the factory.
     *
     * @param BookingFinancials     $financials       Money totals.
     * @param string|null           $special_requests Guest notes.
     * @param BookingItemCollection $items           Per-night lines.
     * @param string|null           $admin_notes      When set, replaces internal admin notes.
     */
    public function fill_financial(BookingFinancials $financials, ?string $special_requests, BookingItemCollection $items, ?string $admin_notes = null): void
    {
        $this->financials = $financials;
        $admin = null !== $admin_notes ? $admin_notes : $this->notes->admin_notes();
        $this->notes = new BookingNotes($special_requests, $admin);
        $this->items = $items;
    }
    /**
     * Rehydrate from persistence row.
     *
     * @param array<string, mixed>  $row   Associative row from wpdb.
     * @param BookingItemCollection $items Per-night rate lines.
     *
     * @return self
     */
    public static function from_persistence(array $row, BookingItemCollection $items): self
    {
        $utc = new \DateTimeZone('UTC');
        $booking = new self();
        $booking->id = (int) $row['id'];
        $booking->booking_number = (string) $row['booking_number'];
        $booking->property_id = (int) $row['property_id'];
        $booking->accommodation_type_id = (int) $row['accommodation_type_id'];
        $booking->guest_id = (int) $row['guest_id'];
        $booking->rate_plan_id = isset($row['rate_plan_id']) ? (int) $row['rate_plan_id'] : null;
        $booking->stay = new StayDetails(new DateTimeImmutable((string) $row['check_in'], $utc), new DateTimeImmutable((string) $row['check_out'], $utc), (int) ($row['adults'] ?? 1), (int) ($row['children'] ?? 0));
        $booking->status = BookingStatus::from_string((string) $row['status']);
        $booking->calendar = BookingCalendarState::from_persistence($row);
        $booking->source = BookingSource::from_string((string) ($row['source'] ?? 'online'));
        $booking->financials = new BookingFinancials((int) $row['total_amount_cents'], (int) ($row['tax_amount_cents'] ?? 0), (int) ($row['fee_amount_cents'] ?? 0), (int) ($row['deposit_amount_cents'] ?? 0), (string) ($row['currency'] ?? 'USD'), (int) ($row['los_discount_cents'] ?? 0), (int) ($row['extras_amount_cents'] ?? 0));
        $booking->notes = new BookingNotes($row['special_requests'] ?? null, $row['admin_notes'] ?? null);
        $booking->snapshots = BookingSnapshots::from_persistence($row);
        $booking->items = $items;
        $booking->timestamps = new BookingTimestamps(isset($row['confirmed_at']) ? new DateTimeImmutable((string) $row['confirmed_at'], $utc) : null, isset($row['cancelled_at']) ? new DateTimeImmutable((string) $row['cancelled_at'], $utc) : null, new DateTimeImmutable((string) $row['created_at'], $utc), new DateTimeImmutable((string) $row['updated_at'], $utc));
        return $booking;
    }
    /**
     * Transition from pending to confirmed.
     *
     * @throws BookingException When current status does not allow confirmation.
     */
    public function confirm(): void
    {
        $this->assert_transition(BookingStatus::confirmed());
        $this->status = BookingStatus::confirmed();
        $this->calendar->hold_expires_at = null;
        $this->timestamps->confirmed_at = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->bump_updated_at();
    }
    /**
     * Transition a pending admin booking into a tentative inventory hold.
     *
     * @param DateTimeImmutable|null $expires_at Optional UTC expiry.
     *
     * @throws BookingException When current status does not allow a tentative hold.
     */
    public function mark_tentative(?DateTimeImmutable $expires_at = null): void
    {
        $this->assert_transition(BookingStatus::tentative());
        $this->status = BookingStatus::tentative();
        $this->calendar->hold_expires_at = $expires_at;
        $this->bump_updated_at();
    }
    /**
     * Transition to cancelled (pending or confirmed only).
     *
     * @param string|null $reason Machine-readable cancellation reason.
     *
     * @throws BookingException When the transition is not allowed.
     */
    public function cancel(?string $reason = null): void
    {
        $this->assert_transition(BookingStatus::cancelled());
        $now = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $this->status = BookingStatus::cancelled();
        $this->calendar->hold_expires_at = null;
        $this->calendar->cancellation_reason = $reason;
        $this->timestamps->cancelled_at = $now;
        $this->bump_updated_at();
    }
    /**
     * Transition confirmed → checked_in.
     *
     * @throws BookingException When the transition is not allowed.
     */
    public function check_in(): void
    {
        $this->assert_transition(BookingStatus::checked_in());
        $this->status = BookingStatus::checked_in();
        $this->bump_updated_at();
    }
    /**
     * Transition checked_in → checked_out.
     *
     * @throws BookingException When the transition is not allowed.
     */
    public function check_out(): void
    {
        $this->assert_transition(BookingStatus::checked_out());
        $this->status = BookingStatus::checked_out();
        $this->bump_updated_at();
    }
    /**
     * Transition confirmed → no_show.
     *
     * @throws BookingException When the transition is not allowed.
     */
    public function mark_no_show(): void
    {
        $this->assert_transition(BookingStatus::no_show());
        $this->status = BookingStatus::no_show();
        $this->bump_updated_at();
    }
    /**
     * Update stay dates and/or accommodation type (confirmed or checked_in only).
     *
     * @param StayDetails $stay        New stay bounds and occupancy.
     * @param int         $accommodation_type_id Accommodation type FK.
     *
     * @throws BookingException When status does not allow modification.
     */
    public function modify_stay_and_accommodation(StayDetails $stay, int $accommodation_type_id): void
    {
        if (BookingStatus::Tentative() !== $this->status && BookingStatus::Confirmed() !== $this->status && BookingStatus::CheckedIn() !== $this->status) {
            throw new BookingException('Booking cannot be modified in the current status.', 'ameliastay_booking_invalid_transition', 422);
        }
        if ($accommodation_type_id < 1) {
            throw new BookingException('Invalid accommodation type.', 'ameliastay_booking_invalid_field', 422, array('field' => 'accommodation_type_id'));
        }
        $dates_changed = $this->stay->check_in->format('Y-m-d') !== $stay->check_in->format('Y-m-d') || $this->stay->check_out->format('Y-m-d') !== $stay->check_out->format('Y-m-d');
        $this->stay = $stay;
        if ($dates_changed || $this->accommodation_type_id !== $accommodation_type_id) {
            $this->calendar->accommodation_id = null;
        }
        $this->accommodation_type_id = $accommodation_type_id;
        $this->bump_updated_at();
    }
    // -----------------------------------------------------------------
    // Internal
    // -----------------------------------------------------------------
    /**
     * Touch updated_at to UTC "now".
     */
    private function bump_updated_at(): void
    {
        $this->timestamps->updated_at = new DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
    /**
     * Guard a status transition.
     *
     * @param BookingStatus $target Desired next status.
     *
     * @throws BookingException When the transition is not allowed.
     */
    private function assert_transition(BookingStatus $target): void
    {
        $this->status->assert_can_transition_to($target);
    }
}
