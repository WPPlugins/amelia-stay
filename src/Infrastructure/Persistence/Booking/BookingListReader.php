<?php

/**
 * Booking list read model.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Service\CalendarBookingPaymentSummaryService;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ReadModel\BookingListCriteria;
use AmeliaStay\Domain\Booking\ValueObject\BookingItemCollection;
use AmeliaStay\Domain\Payment\ReadModel\BookingPaymentSummary;
use AmeliaStay\Domain\Payment\ValueObject\PaymentStatus;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
use AmeliaStay\Infrastructure\Persistence\WpdbTransactionManager;
use Generator;
/**
 * Reads display rows without loading nightly items or full drawer policies.
 */
final class BookingListReader
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * @var GuestMapper
     */
    private GuestMapper $guests;
    /**
     * @var CalendarBookingPaymentSummaryService
     */
    private CalendarBookingPaymentSummaryService $payments;
    /**
     * @var \AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService|null
     */
    private ?\AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService $capabilities = null;
    /**
     * @var \AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery|null
     */
    private ?\AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery $timeline = null;
    /**
     * Constructor.
     *
     * @param object                                                                            $wpdb Database.
     * @param GuestMapper                                                                       $guests PII mapper.
     * @param CalendarBookingPaymentSummaryService                                              $payments Shared payment presentation.
     * @param \AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService|null $capabilities Shared action policy.
     * @param \AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery|null        $timeline Shared conflict projection.
     */
    public function __construct(object $wpdb, GuestMapper $guests, CalendarBookingPaymentSummaryService $payments, ?\AmeliaStay\Application\Booking\Service\BookingTransitionCapabilitiesService $capabilities = null, ?\AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery $timeline = null)
    {
        $this->wpdb = $wpdb;
        $this->guests = $guests;
        $this->payments = $payments;
        $this->capabilities = $capabilities;
        $this->timeline = $timeline;
    }
    /**
     * Read minimal filter options, including inactive types with historic bookings.
     *
     * @param int $property_id Property scope.
     * @return array<int,array{id:int,name:string}>
     * @throws \RuntimeException When the database read fails.
     */
    public function accommodation_options(int $property_id): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT id, name FROM %i WHERE property_id = %d AND deleted_at IS NULL ORDER BY name, id', $wpdb->prefix . 'amst_accommodation_types', $property_id), \ARRAY_A);
        if ('' !== $this->wpdb->last_error) {
            throw new \RuntimeException('Booking accommodation options read failed.');
        }
        return array_map(static fn(array $row): array => array('id' => (int) $row['id'], 'name' => (string) $row['name']), $rows ?? array());
    }
    /**
     * Execute work in a nonlocking consistent snapshot.
     *
     * @param callable $work Reader callback.
     * @return mixed
     * @throws \Throwable Preserves read failures.
     */
    public function snapshot(callable $work)
    {
        $transaction = new WpdbTransactionManager($this->wpdb);
        $transaction->begin_snapshot();
        try {
            $result = $work();
            $transaction->commit();
            return $result;
        } catch (\Throwable $error) {
            $transaction->rollback();
            throw $error;
        }
    }
    /**
     * Return the requested page and the count of all filtered results.
     *
     * @param BookingListCriteria $criteria Filters.
     * @return array<string,mixed>
     */
    public function page(BookingListCriteria $criteria): array
    {
        $result = $this->search($criteria);
        return array('items' => array_values($result->rows), 'total' => $result->total, 'page' => $result->page, 'per_page' => $result->per_page, 'view_counts' => $result->view_counts, 'facet_counts' => $result->facet_counts);
    }
    /**
     * Search aggregates and their list projection in one consistent snapshot.
     *
     * @param BookingListCriteria $criteria Filters.
     * @return \AmeliaStay\Domain\Booking\Repository\BookingSearchPage
     */
    public function search(BookingListCriteria $criteria): \AmeliaStay\Domain\Booking\Repository\BookingSearchPage
    {
        return $this->snapshot(fn() => $this->read_page($this->with_attention($criteria)));
    }
    /**
     * Freeze the clock and reuse property-wide calendar attention.
     *
     * @param BookingListCriteria $criteria Filters.
     */
    public function with_attention(BookingListCriteria $criteria): BookingListCriteria
    {
        $attention = null === $this->timeline ? $criteria->attention : $this->timeline->conflicts($criteria->property_id)['attention'] ?? array();
        return new BookingListCriteria($criteria->property_id, $criteria->filters, $criteria->timezone, $criteria->now(), $attention, ($criteria->filters['order_by'] ?? '') === 'guest' ? $this->guest_order($criteria->property_id) : array());
    }
    /**
     * Sort distinct guest identities once, so that each batch of bookings stays small.
     * Encrypted names cannot be ordered meaningfully by the database ciphertext.
     *
     * @param int $property_id Property scope.
     * @return int[]
     * @throws \RuntimeException On database failure.
     */
    private function guest_order(int $property_id): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT DISTINCT g.id, g.first_name, g.last_name, g.email, g.pii_encrypted FROM %i g INNER JOIN %i b ON b.guest_id = g.id WHERE b.property_id = %d AND b.deleted_at IS NULL AND g.deleted_at IS NULL', $wpdb->prefix . 'amst_guests', $wpdb->prefix . 'amst_bookings', $property_id), \ARRAY_A);
        if ('' !== (string) $wpdb->last_error) {
            throw new \RuntimeException('Guest ordering read failed.');
        }
        $names = array();
        foreach ($rows ?? array() as $row) {
            $names[(int) $row['id']] = mb_strtolower($this->guests->booking_contact_from_row($row)['name'] ?? '');
        }
        asort($names, \SORT_NATURAL);
        return array_keys($names);
    }
    /**
     * Read a page within the caller's snapshot.
     *
     * @param BookingListCriteria $criteria Filters.
     * @return \AmeliaStay\Domain\Booking\Repository\BookingSearchPage
     */
    private function read_page(BookingListCriteria $criteria): \AmeliaStay\Domain\Booking\Repository\BookingSearchPage
    {
        $page = max(1, (int) ($criteria->filters['page'] ?? 1));
        $size = max(1, min(100, (int) ($criteria->filters['per_page'] ?? 20)));
        $offset = ($page - 1) * $size;
        $sql = new \AmeliaStay\Infrastructure\Persistence\Booking\BookingListSql($this->wpdb);
        if ('' === $criteria->search()) {
            $total = $sql->count($criteria);
            $rows = $sql->rows($criteria, $size, $offset);
        } else {
            $total = 0;
            $rows = array();
            foreach ($this->matching_rows($criteria) as $row) {
                if ($total >= $offset && count($rows) < $size) {
                    $rows[] = $row;
                }
                ++$total;
            }
        }
        $entities = array_map(static fn(array $row): Booking => Booking::from_persistence($row, new BookingItemCollection(array())), $rows);
        $result = new \AmeliaStay\Domain\Booking\Repository\BookingSearchPage(new \AmeliaStay\Domain\Booking\Repository\BookingCollection($entities), $total, $page, $size);
        $result->rows = array_column($this->present($criteria, $rows), null, 'id');
        $result->view_counts = $sql->view_counts($criteria);
        $facets = new \AmeliaStay\Infrastructure\Persistence\Booking\BookingListFacets();
        $result->facet_counts = '' === $criteria->search() ? $facets->aggregate($criteria, $sql) : $facets->count($criteria, $this->matching_rows($facets->criteria($criteria)));
        return $result;
    }
    /**
     * Verify candidate matches after decryption; never search ciphertext as names.
     *
     * @param BookingListCriteria $criteria Filters.
     * @return Generator<int,array<string,mixed>>
     */
    public function matching_rows(BookingListCriteria $criteria): Generator
    {
        $sql = new \AmeliaStay\Infrastructure\Persistence\Booking\BookingListSql($this->wpdb);
        $offset = 0;
        $search = $criteria->search();
        do {
            $rows = $sql->rows($criteria, 500, $offset);
            foreach ($rows as $row) {
                if ('' === $search) {
                    yield $row;
                    continue;
                }
                $contact = $this->guests->booking_contact_from_row($row);
                $haystack = implode(' ', array($row['booking_number'], $contact['name'], $contact['email']));
                if (\false !== mb_stripos($haystack, $search)) {
                    yield $row;
                }
            }
            $count = count($rows);
            $offset += 500;
        } while (500 === $count);
    }
    /**
     * Map a batch and share the existing drawer payment rules.
     *
     * @param BookingListCriteria            $criteria Filters.
     * @param array<int,array<string,mixed>> $rows Booking rows.
     * @return array<int,array<string,mixed>>
     */
    public function present(BookingListCriteria $criteria, array $rows): array
    {
        if (array() === $rows) {
            return array();
        }
        $payments = (new \AmeliaStay\Infrastructure\Persistence\Booking\BookingListPayments($this->wpdb))->summarize_for_bookings($criteria->property_id, array_map('intval', array_column($rows, 'id')));
        $result = array();
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $booking = Booking::from_persistence($row, new BookingItemCollection(array()));
            $item = array_intersect_key($row, array_flip(array('booking_number', 'status', 'check_in', 'check_out', 'source', 'currency', 'created_at', 'accommodation_type_name', 'accommodation_number')));
            foreach (array('id', 'property_id', 'guest_id', 'accommodation_type_id', 'adults', 'children', 'total_amount_cents') as $key) {
                $item[$key] = (int) $row[$key];
            }
            $item['accommodation_id'] = null === $row['accommodation_id'] ? null : (int) $row['accommodation_id'];
            $item['guest'] = $this->guests->booking_contact_from_row($row);
            $item['payment_summary'] = $this->payments->from_payment($booking, $payments[$id] ?? new BookingPaymentSummary($id, 0, 0, 0, PaymentStatus::Pending(), 0), (int) ($row['fee_cents'] ?? 0), (int) ($row['adjustment_cents'] ?? 0))->to_array();
            $item['guest']['id'] = (int) $row['guest_id'];
            $item['cancellation_reason'] = $row['cancellation_reason'] ?? null;
            $item['hold_expires_at'] = $row['hold_expires_at'] ?? null;
            $item['nights'] = (int) $booking->stay->check_in->diff($booking->stay->check_out)->days;
            $item['accommodation_type'] = array('id' => (int) $row['accommodation_type_id'], 'name' => $row['accommodation_type_name']);
            $item['accommodation'] = null === $item['accommodation_id'] ? null : array('id' => $item['accommodation_id'], 'number' => $row['accommodation_number']);
            $item['total_cents'] = $item['total_amount_cents'];
            $item['paid_cents'] = $item['payment_summary']['paid_amount_cents'];
            $item['balance_due_cents'] = $item['payment_summary']['balance_due_cents'];
            $item['payment_state'] = $item['payment_summary']['state'];
            $item['retained_cents'] = $payments[$id]->retained_amount_cents ?? 0;
            $item['fee_cents'] = (int) ($row['fee_cents'] ?? 0);
            $item['available_actions'] = (($nullsafeVariable1 = $this->capabilities) ? $nullsafeVariable1->for_booking($booking) : null) ?? array();
            $item['edit_policy'] = (new \AmeliaStay\Domain\Booking\Service\BookingEditPolicy())->for_booking($booking);
            $result[] = $item;
        }
        return $result;
    }
}
