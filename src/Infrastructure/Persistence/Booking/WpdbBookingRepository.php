<?php

/**
 * Booking persistence via $wpdb.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\Repository\BookingCollection;
use AmeliaStay\Domain\Booking\Repository\BookingRepositoryInterface;
use AmeliaStay\Domain\Booking\Repository\BookingSearchCriteria;
use AmeliaStay\Domain\Booking\Repository\BookingSearchPage;
use AmeliaStay\Domain\Booking\ValueObject\BookingItem;
use AmeliaStay\Domain\Booking\ValueObject\BookingItemCollection;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use DateTimeImmutable;
use DateTimeZone;
use AmeliaStay\Infrastructure\Persistence\WpdbLockedRead;
/**
 * Implements booking CRUD against `amst_bookings` and `amst_booking_items`.
 */
final class WpdbBookingRepository implements BookingRepositoryInterface
{
    /**
     * @var BookingListReader|null
     */
    private ?\AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader $list_reader = null;
    use \AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingDiscountSnapshots;
    /**
     * WordPress DB abstraction (global `$wpdb` or test stub).
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Fully-qualified bookings table name.
     *
     * @var string
     */
    private string $bookings_table;
    /**
     * Fully-qualified booking_items table name.
     *
     * @var string
     */
    private string $items_table;
    /**
     * Search SQL gateway.
     *
     * @var WpdbBookingSearchGateway
     */
    private \AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingSearchGateway $search_gateway;
    /**
     * Physical-room assignment collision query.
     *
     * @var WpdbBookingAssignmentGateway
     */
    private \AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingAssignmentGateway $assignment_gateway;
    /**
     * Constructor — captures the global $wpdb reference.
     *
     * @param BookingListReader|null $list_reader Extended collection read model.
     */
    public function __construct(?\AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader $list_reader = null)
    {
        $this->list_reader = $list_reader;
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->bookings_table = $wpdb->prefix . 'amst_bookings';
        $this->items_table = $wpdb->prefix . 'amst_booking_items';
        $this->search_gateway = new \AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingSearchGateway($wpdb, $this->bookings_table);
        $this->assignment_gateway = new \AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingAssignmentGateway($wpdb, $this->bookings_table);
    }
    /**
     * Find a booking by its primary key.
     *
     * @param int $id Booking PK.
     *
     * @return Booking|null Null when no matching row exists.
     */
    public function find_by_id(int $id): ?Booking
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d AND deleted_at IS NULL LIMIT 1', $this->bookings_table, $id), \ARRAY_A);
        return $this->hydrate_optional_booking($row);
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $id          Booking PK.
     *
     * @throws \RuntimeException When the row could not be locked (lock wait timeout, deadlock): "not found"
     *                           would let the caller go on without the lock it asked for.
     */
    public function find_by_id_for_update(int $property_id, int $id): ?Booking
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d AND property_id = %d AND deleted_at IS NULL LIMIT 1 FOR UPDATE', $this->bookings_table, $id, $property_id), \ARRAY_A);
        return $this->hydrate_optional_booking(WpdbLockedRead::row_or_fail($wpdb, $row, 'Booking row'));
    }
    /**
     * Find a booking by its human-readable number.
     *
     * @param string $number Format AS-YYYYMMDD-NNN.
     *
     * @return Booking|null Null when no matching row exists.
     */
    public function find_by_booking_number(string $number): ?Booking
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE booking_number = %s AND deleted_at IS NULL LIMIT 1', $this->bookings_table, $number), \ARRAY_A);
        return $this->hydrate_optional_booking($row);
    }
    /**
     * Insert or update a booking and its items.
     *
     * @param Booking $booking Aggregate root to persist.
     *
     * @return Booking The persisted booking (PK populated on insert).
     */
    public function save(Booking $booking): Booking
    {
        $saved = null === $booking->id ? $this->insert($booking) : $this->update($booking);
        \do_action('ameliastay_booking_payment_changed', $saved->property_id, $saved->id);
        return $saved;
    }
    /**
     * Soft-delete a failed checkout without changing its items or coupon redemption.
     *
     * @param Booking $booking Persisted booking in its property scope.
     * @throws \RuntimeException When the update fails or matches no booking.
     */
    public function discard(Booking $booking): void
    {
        (new \AmeliaStay\Infrastructure\Persistence\Booking\WpdbDiscardedBookingGateway($this->wpdb, $this->bookings_table))->discard($booking);
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Owning property.
     * @param int $booking_id Discarded booking ID.
     */
    public function restore_discarded_as_cancelled(int $property_id, int $booking_id): ?Booking
    {
        return $this->hydrate_optional_booking((new \AmeliaStay\Infrastructure\Persistence\Booking\WpdbDiscardedBookingGateway($this->wpdb, $this->bookings_table))->restore($property_id, $booking_id));
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Owning property.
     * @param int $booking_id Discarded booking ID.
     */
    public function find_discarded(int $property_id, int $booking_id): ?Booking
    {
        $wpdb = $this->wpdb;
        return $this->hydrate_optional_booking($wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE id = %d AND property_id = %d AND deleted_at IS NOT NULL LIMIT 1', $this->bookings_table, $booking_id, $property_id), \ARRAY_A));
    }
    /**
     * Search bookings with pagination.
     *
     * @param BookingSearchCriteria $criteria Filtering and pagination params.
     *
     * @return BookingSearchPage One page of results.
     */
    public function search(BookingSearchCriteria $criteria): BookingSearchPage
    {
        if (null !== $criteria->list && null !== $this->list_reader) {
            return $this->list_reader->search($criteria->list);
        }
        $total = $this->search_gateway->run_count($criteria);
        $offset = (\max(1, $criteria->page) - 1) * $criteria->per_page;
        $rows = $this->search_gateway->run_select($criteria, $criteria->per_page, $offset);
        $bookings = $this->hydrate_bookings(\is_array($rows) ? $rows : array());
        return new BookingSearchPage(new BookingCollection($bookings), $total, $criteria->page, $criteria->per_page);
    }
    /**
     * Check whether another inventory-holding booking overlaps a room assignment.
     *
     * @param int               $property_id       Property scope.
     * @param int               $accommodation_id  Physical room id.
     * @param DateTimeImmutable $check_in          Inclusive arrival.
     * @param DateTimeImmutable $check_out         Exclusive departure.
     * @param int|null          $exclude_booking_id Booking id excluded from the check.
     */
    public function has_assigned_overlap(int $property_id, int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, ?int $exclude_booking_id = null): bool
    {
        return $this->assignment_gateway->has_overlap($property_id, $accommodation_id, $check_in, $check_out, $exclude_booking_id);
    }
    /**
     * Find active bookings assigned to the room and overlapping a stay.
     *
     * @param int               $property_id       Property scope.
     * @param int               $accommodation_id  Physical room id.
     * @param DateTimeImmutable $check_in          Inclusive arrival.
     * @param DateTimeImmutable $check_out         Exclusive departure.
     * @param int|null          $exclude_booking_id Booking id excluded from results.
     *
     * @return Booking[]
     */
    public function find_assigned_overlaps(int $property_id, int $accommodation_id, DateTimeImmutable $check_in, DateTimeImmutable $check_out, ?int $exclude_booking_id = null): array
    {
        return $this->hydrate_bookings($this->assignment_gateway->find_overlap_rows($property_id, $accommodation_id, $check_in, $check_out, $exclude_booking_id));
    }
    // ------------------------------------------------------------------
    // Insert / Update
    // ------------------------------------------------------------------
    /**
     * Persist a new booking and its items.
     *
     * @param Booking $booking Aggregate with null id.
     *
     * @return Booking With PK populated.
     *
     * @throws \RuntimeException On database failure.
     */
    private function insert(Booking $booking): Booking
    {
        $wpdb = $this->wpdb;
        // Both columns come from the entity, in UTC, never from the database clock.
        $row = $this->booking_to_row($booking);
        $row['created_at'] = $booking->timestamps->created_at->format('Y-m-d H:i:s');
        $row['updated_at'] = $booking->timestamps->updated_at->format('Y-m-d H:i:s');
        $result = $wpdb->insert($this->bookings_table, $row, \array_merge($this->booking_formats(), array('%s', '%s')));
        if (\false === $result) {
            throw new \RuntimeException(\esc_html(\sprintf('Failed to insert booking: %s', (string) $wpdb->last_error)));
        }
        $id = (int) $wpdb->insert_id;
        $booking->id = $id;
        $booking->items = $booking->items->with_booking_id($id);
        $this->insert_items($booking->items);
        return $booking;
    }
    /**
     * Update an existing booking and replace its items.
     *
     * @param Booking $booking Aggregate with non-null id.
     *
     * @return Booking Same instance after persistence.
     *
     * @throws \RuntimeException On database failure.
     */
    private function update(Booking $booking): Booking
    {
        $wpdb = $this->wpdb;
        $update_result = $wpdb->update($this->bookings_table, $this->booking_to_row($booking), array('id' => $booking->id), $this->booking_formats(), array('%d'));
        if (\false === $update_result) {
            throw new \RuntimeException(\esc_html(\sprintf('Failed to update booking %d: %s', $booking->id, (string) $wpdb->last_error)));
        }
        (new \AmeliaStay\Infrastructure\Persistence\Booking\WpdbBookingVersion($this->wpdb, $this->bookings_table))->touch_when_changed($booking, (int) $update_result);
        $delete_result = $wpdb->delete($this->items_table, array('booking_id' => $booking->id), array('%d'));
        if (\false === $delete_result) {
            throw new \RuntimeException(\esc_html(\sprintf('Failed to delete items for booking %d: %s', $booking->id, (string) $wpdb->last_error)));
        }
        $this->insert_items($booking->items);
        return $booking;
    }
    /**
     * Map entity to an associative row for $wpdb insert/update.
     *
     * @param Booking $booking Source entity.
     *
     * @return array<string, mixed>
     */
    private function booking_to_row(Booking $booking): array
    {
        return array('booking_number' => $booking->booking_number, 'property_id' => $booking->property_id, 'accommodation_type_id' => $booking->accommodation_type_id, 'accommodation_id' => $booking->calendar->accommodation_id, 'guest_id' => $booking->guest_id, 'rate_plan_id' => $booking->rate_plan_id, 'check_in' => $booking->stay->check_in->format('Y-m-d'), 'check_out' => $booking->stay->check_out->format('Y-m-d'), 'adults' => $booking->stay->adults, 'children' => $booking->stay->children, 'status' => $booking->status->value(), 'hold_expires_at' => null !== $booking->calendar->hold_expires_at ? $booking->calendar->hold_expires_at->format('Y-m-d H:i:s') : null, 'source' => $booking->source->value(), 'total_amount_cents' => $booking->financials->get_total_amount_cents(), 'tax_amount_cents' => $booking->financials->get_tax_amount_cents(), 'extras_amount_cents' => $booking->financials->get_extras_amount_cents(), 'fee_amount_cents' => $booking->financials->get_fee_amount_cents(), 'deposit_amount_cents' => $booking->financials->get_deposit_amount_cents(), 'currency' => $booking->financials->get_currency(), 'special_requests' => $booking->notes->special_requests(), 'admin_notes' => $booking->notes->admin_notes(), 'confirmed_at' => null !== $booking->timestamps->confirmed_at ? $booking->timestamps->confirmed_at->format('Y-m-d H:i:s') : null, 'cancelled_at' => null !== $booking->timestamps->cancelled_at ? $booking->timestamps->cancelled_at->format('Y-m-d H:i:s') : null, 'cancellation_reason' => $booking->calendar->cancellation_reason, 'cancellation_policy_snapshot' => $booking->snapshots->cancellation_policy, 'charge_snapshot' => $booking->snapshots->charge, 'balance_due_days_before' => null === $booking->snapshots->balance_due_days ? null : (string) (int) $booking->snapshots->balance_due_days);
    }
    /**
     * Format specifiers matching booking_to_row column order.
     *
     * @return string[]
     */
    private function booking_formats(): array
    {
        return array('%s', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%d', '%d', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s');
    }
    /**
     * Batch-insert booking items. Callers must run this inside an active
     * transaction so any failure rolls back the parent booking row.
     *
     * @param BookingItemCollection $items Per-night rate lines.
     *
     * @throws \RuntimeException On database failure.
     */
    private function insert_items(BookingItemCollection $items): void
    {
        $wpdb = $this->wpdb;
        foreach ($items as $item) {
            $result = $wpdb->insert($this->items_table, array('property_id' => $item->property_id, 'booking_id' => $item->booking_id, 'stay_date' => $item->stay_date->format('Y-m-d'), 'rate_amount_cents' => $item->rate_amount_cents, 'rate_plan_id' => $item->rate_plan_id), array('%d', '%d', '%s', '%d', '%d'));
            if (\false === $result) {
                throw new \RuntimeException(\esc_html(\sprintf('Failed to insert booking item (booking=%d, stay_date=%s): %s', $item->booking_id, $item->stay_date->format('Y-m-d'), (string) $wpdb->last_error)));
            }
        }
    }
    // ------------------------------------------------------------------
    // Item loading
    // ------------------------------------------------------------------
    /**
     * Hydrate a nullable booking query result.
     *
     * @param mixed $row Query result.
     */
    private function hydrate_optional_booking($row): ?Booking
    {
        if (!\is_array($row)) {
            return null;
        }
        return Booking::from_persistence($row, $this->load_items((int) $row['property_id'], (int) $row['id']));
    }
    /**
     * Load per-night items for a booking.
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Parent booking PK.
     *
     * @return BookingItemCollection Ordered by stay_date ascending.
     */
    private function load_items(int $property_id, int $booking_id): BookingItemCollection
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND booking_id = %d ORDER BY stay_date ASC', $this->items_table, $property_id, $booking_id), \ARRAY_A);
        return $this->hydrate_items(\is_array($rows) ? $rows : array());
    }
    /**
     * Hydrate BookingItem value objects from raw rows.
     *
     * @param array<int, array<string, mixed>> $rows Raw rows.
     *
     * @return BookingItemCollection
     */
    private function hydrate_items(array $rows): BookingItemCollection
    {
        $utc = new DateTimeZone('UTC');
        $items = array();
        foreach ($rows as $row) {
            $items[] = new BookingItem((int) $row['property_id'], (int) $row['booking_id'], new DateTimeImmutable((string) $row['stay_date'], $utc), (int) $row['rate_amount_cents'], isset($row['rate_plan_id']) ? (int) $row['rate_plan_id'] : null);
        }
        return new BookingItemCollection($items);
    }
    /**
     * Hydrate a set of Booking aggregates from booking rows, batch-loading
     * their per-night items in a single query to avoid N+1.
     *
     * @param array<int, array<string, mixed>> $rows Raw booking rows.
     *
     * @return Booking[] Ordered same as $rows.
     */
    private function hydrate_bookings(array $rows): array
    {
        if (array() === $rows) {
            return array();
        }
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['id'];
        }
        $grouped = $this->fetch_items_grouped($ids);
        $empty = new BookingItemCollection(array());
        $bookings = array();
        foreach ($rows as $row) {
            $booking_id = (int) $row['id'];
            $items = isset($grouped[$booking_id]) ? $this->hydrate_items($grouped[$booking_id]) : $empty;
            $bookings[] = Booking::from_persistence($row, $items);
        }
        return $bookings;
    }
    /**
     * Fetch item rows for a batch of booking IDs grouped by booking_id.
     *
     * @param int[] $booking_ids Parent booking PKs (de-duped internally).
     *
     * @return array<int, array<int, array<string, mixed>>> Rows keyed by booking_id.
     */
    private function fetch_items_grouped(array $booking_ids): array
    {
        $wpdb = $this->wpdb;
        $ids = \array_values(\array_unique(\array_map('intval', $booking_ids)));
        if (array() === $ids) {
            return array();
        }
        $prepared_ids = array();
        foreach ($ids as $id) {
            $prepared_ids[] = $wpdb->prepare('%d', $id);
        }
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i', $this->items_table) . ' WHERE booking_id IN (' . \implode(',', $prepared_ids) . ')' . ' ORDER BY booking_id ASC, stay_date ASC', \ARRAY_A);
        $grouped = array();
        foreach ((array) $rows as $row) {
            $key = (int) $row['booking_id'];
            $grouped[$key][] = $row;
        }
        return $grouped;
    }
}
