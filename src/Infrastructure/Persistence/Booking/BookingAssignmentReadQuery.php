<?php

/**
 * Read models for manual room assignment.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Booking;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Options\CalendarSyncStorage;
use AmeliaStay\Application\Booking\Service\BookingAssignmentQueueSummaryService;
use AmeliaStay\Domain\Booking\Entity\Booking;
use AmeliaStay\Domain\Booking\ReadModel\UnassignedBookingCriteria;
use AmeliaStay\Domain\Booking\Service\BookingAssignmentPolicy;
use AmeliaStay\Domain\Booking\Service\RoomAssignmentRanker;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
use DateTimeImmutable;
use DateTimeZone;
/**
 * Builds the unassigned queue and room-option projections directly from wpdb.
 */
final class BookingAssignmentReadQuery
{
    /**
     * @var object
     */
    private object $wpdb;
    /**
     * @var GuestMapper
     */
    private GuestMapper $guest_mapper;
    /**
     * @var BookingAssignmentPolicy
     */
    private BookingAssignmentPolicy $policy;
    /**
     * @var RoomAssignmentRanker
     */
    private RoomAssignmentRanker $ranker;
    /**
     * @var BookingAssignmentQueueSummaryService
     */
    private BookingAssignmentQueueSummaryService $summary_service;
    /**
     * Constructor.
     *
     * @param object                               $wpdb        WordPress database connection.
     * @param GuestMapper                          $guest_mapper Guest PII mapper.
     * @param BookingAssignmentPolicy              $policy      Shared eligibility policy.
     * @param RoomAssignmentRanker                 $ranker      Operational-readiness ranker.
     * @param BookingAssignmentQueueSummaryService $summary_service Queue assignment summaries.
     */
    public function __construct(object $wpdb, GuestMapper $guest_mapper, BookingAssignmentPolicy $policy, RoomAssignmentRanker $ranker, BookingAssignmentQueueSummaryService $summary_service)
    {
        $this->wpdb = $wpdb;
        $this->guest_mapper = $guest_mapper;
        $this->policy = $policy;
        $this->ranker = $ranker;
        $this->summary_service = $summary_service;
    }
    /**
     * Return a complete property-scoped queue page.
     *
     * @param UnassignedBookingCriteria $criteria Queue filters.
     *
     * @return array{items:array<int,array<string,mixed>>,total:int,page:int,per_page:int,summary:array<string,int|null>}
     */
    public function list_unassigned(UnassignedBookingCriteria $criteria): array
    {
        $wpdb = $this->wpdb;
        $type_id = $criteria->accommodation_type_id ?? 0;
        $status = $criteria->status ?? '';
        $search = $criteria->search;
        $search_like = '%' . $wpdb->esc_like($search) . '%';
        $email_fingerprint = $this->search_email_fingerprint($search);
        $counts = $this->count_unassigned($criteria, $type_id, $status, $search_like, $email_fingerprint);
        $total = $counts['total'];
        switch ($criteria->order_by) {
            case 'booking_number':
                $order_column = 'booking_number';
                break;
            case 'created_at':
                $order_column = 'created_at';
                break;
            default:
                $order_column = 'check_in';
                break;
        }
        $per_page = \max(1, \min(100, $criteria->per_page));
        $page = \max(1, $criteria->page);
        $offset = ($page - 1) * $per_page;
        $rows = 'DESC' === \strtoupper($criteria->order_dir) ? $this->select_unassigned_desc($criteria, $type_id, $status, $search_like, $email_fingerprint, $order_column, $per_page, $offset) : $this->select_unassigned_asc($criteria, $type_id, $status, $search_like, $email_fingerprint, $order_column, $per_page, $offset);
        $summary_rows = $total <= BookingAssignmentQueueSummaryService::MAX_BOOKINGS ? $this->select_unassigned_summary_rows($criteria, $type_id, $status, $search_like, $email_fingerprint) : \array_map(static fn(array $row): array => array('booking_id' => $row['id']) + $row, $rows);
        $projection = $this->summary_service->summarize($criteria->property_id, $summary_rows);
        $items = \array_map(function (array $row) use ($projection): array {
            $item = $this->map_unassigned_row($row);
            $item['assignment_summary'] = $projection['by_booking'][$item['id']] ?? $this->empty_assignment_summary();
            return $item;
        }, $rows);
        return array('items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $per_page, 'summary' => array('total' => $total, 'arriving_today' => $counts['arriving_today'], 'auto_assignable' => $total <= BookingAssignmentQueueSummaryService::MAX_BOOKINGS ? $projection['summary']['auto_assignable'] : null));
    }
    /**
     * Count the complete filtered queue without loading individual bookings.
     *
     * @param UnassignedBookingCriteria $criteria Queue filters.
     * @param int                       $type_id Optional type or zero.
     * @param string                    $status Optional status.
     * @param string                    $search_like Escaped LIKE value.
     * @param string                    $email_fingerprint Exact email fingerprint.
     *
     * @return array{total:int,arriving_today:int}
     */
    private function count_unassigned(UnassignedBookingCriteria $criteria, int $type_id, string $status, string $search_like, string $email_fingerprint): array
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(b.check_in = %s), 0) AS arriving_today\n\t\t\t\tFROM %i b\n\t\t\t\t\tLEFT JOIN %i g ON g.id = b.guest_id AND g.deleted_at IS NULL\n\t\t\t\t\tLEFT JOIN %i t ON t.id = b.accommodation_type_id AND t.deleted_at IS NULL\n\t\t\t\tWHERE b.property_id = %d AND b.accommodation_id IS NULL AND b.deleted_at IS NULL\n\t\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND (%d = 0 OR b.accommodation_type_id = %d)\n\t\t\t\t\tAND (%s = '' OR b.status = %s)\n\t\t\t\t\tAND (%s = '' OR b.check_in = NULLIF(%s, ''))\n\t\t\t\t\tAND (%s = '' OR b.booking_number LIKE %s OR t.name LIKE %s\n\t\t\t\t\t\tOR (%s != '' AND g.email_fingerprint = %s)\n\t\t\t\t\t\tOR (COALESCE(g.pii_encrypted, 0) = 0 AND (g.first_name LIKE %s OR g.last_name LIKE %s)))", $this->summary_service->local_today($criteria->property_id), $wpdb->prefix . 'amst_bookings', $wpdb->prefix . 'amst_guests', $wpdb->prefix . 'amst_accommodation_types', $criteria->property_id, $type_id, $type_id, $status, $status, $criteria->check_in_date ?? '', $criteria->check_in_date ?? '', $criteria->search, $search_like, $search_like, $email_fingerprint, $email_fingerprint, $search_like, $search_like), \ARRAY_A);
        return array('total' => (int) ($row['total'] ?? 0), 'arriving_today' => (int) ($row['arriving_today'] ?? 0));
    }
    /**
     * Select at most the synchronous assignment limit for a complete readiness summary.
     *
     * @param UnassignedBookingCriteria $criteria Queue filters.
     * @param int                       $type_id Optional type or zero.
     * @param string                    $status Optional status.
     * @param string                    $search_like Escaped LIKE value.
     * @param string                    $email_fingerprint Exact email fingerprint.
     *
     * @return array<int,array<string,mixed>>
     */
    private function select_unassigned_summary_rows(UnassignedBookingCriteria $criteria, int $type_id, string $status, string $search_like, string $email_fingerprint): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT b.id AS booking_id, b.accommodation_type_id, b.check_in, b.check_out\n\t\t\t\tFROM %i b\n\t\t\t\t\tLEFT JOIN %i g ON g.id = b.guest_id AND g.deleted_at IS NULL\n\t\t\t\t\tLEFT JOIN %i t ON t.id = b.accommodation_type_id AND t.deleted_at IS NULL\n\t\t\t\tWHERE b.property_id = %d AND b.accommodation_id IS NULL AND b.deleted_at IS NULL\n\t\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND (%d = 0 OR b.accommodation_type_id = %d)\n\t\t\t\t\tAND (%s = '' OR b.status = %s)\n\t\t\t\t\tAND (%s = '' OR b.check_in = NULLIF(%s, ''))\n\t\t\t\t\tAND (%s = '' OR b.booking_number LIKE %s OR t.name LIKE %s\n\t\t\t\t\t\tOR (%s != '' AND g.email_fingerprint = %s)\n\t\t\t\t\t\tOR (COALESCE(g.pii_encrypted, 0) = 0 AND (g.first_name LIKE %s OR g.last_name LIKE %s)))\n\t\t\t\tORDER BY b.id ASC LIMIT %d", $wpdb->prefix . 'amst_bookings', $wpdb->prefix . 'amst_guests', $wpdb->prefix . 'amst_accommodation_types', $criteria->property_id, $type_id, $type_id, $status, $status, $criteria->check_in_date ?? '', $criteria->check_in_date ?? '', $criteria->search, $search_like, $search_like, $email_fingerprint, $email_fingerprint, $search_like, $search_like, BookingAssignmentQueueSummaryService::MAX_BOOKINGS), \ARRAY_A);
        return \is_array($rows) ? $rows : array();
    }
    /**
     * Return every active room in the booking's property and accommodation type.
     *
     * @param Booking $booking Booking needing assignment.
     *
     * @return array<int,array<string,mixed>>
     */
    public function assignment_options(Booking $booking): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT a.id, a.accommodation_number, a.floor, a.housekeeping_status, a.sort_order,\n\t\t\t\t\tEXISTS (\n\t\t\t\t\t\tSELECT 1 FROM %i other\n\t\t\t\t\t\tWHERE other.property_id = %d AND other.accommodation_id = a.id\n\t\t\t\t\t\t\tAND other.id != %d AND other.deleted_at IS NULL\n\t\t\t\t\t\t\tAND other.status IN ('tentative','confirmed','checked_in')\n\t\t\t\t\t\t\tAND (other.status != 'tentative' OR other.hold_expires_at IS NULL OR other.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\t\t\tAND other.check_in < %s AND other.check_out > %s\n\t\t\t\t\t) AS has_overlap,\n\t\t\t\t\tEXISTS (\n\t\t\t\t\t\tSELECT 1 FROM %i ooo\n\t\t\t\t\t\tWHERE ooo.property_id = %d AND ooo.accommodation_id = a.id\n\t\t\t\t\t\t\tAND ooo.service_status = 'out_of_order' AND ooo.deleted_at IS NULL\n\t\t\t\t\t\t\tAND ooo.start_date < %s AND (ooo.end_date IS NULL OR ooo.end_date > %s)\n\t\t\t\t\t) AS out_of_order,\n\t\t\t\t\tEXISTS (\n\t\t\t\t\t\tSELECT 1 FROM %i oos\n\t\t\t\t\t\tWHERE oos.property_id = %d AND oos.accommodation_id = a.id\n\t\t\t\t\t\t\tAND oos.service_status = 'out_of_service' AND oos.deleted_at IS NULL\n\t\t\t\t\t\t\tAND oos.start_date < %s AND (oos.end_date IS NULL OR oos.end_date > %s)\n\t\t\t\t\t) AS out_of_service,\n\t\t\t\t\tEXISTS (\n\t\t\t\t\t\tSELECT 1 FROM %i k WHERE k.property_id = a.property_id AND k.accommodation_id = a.id\n\t\t\t\t\t\t\tAND k.external_check_in < %s AND k.external_check_out > %s\n\t\t\t\t\t) AS external_block\n\t\t\t\tFROM %i a\n\t\t\t\tWHERE a.property_id = %d AND a.accommodation_type_id = %d AND a.status = 'active'\n\t\t\t\tORDER BY a.sort_order ASC, a.id ASC", $wpdb->prefix . 'amst_bookings', $booking->property_id, (int) $booking->id, $booking->stay->check_out->format('Y-m-d'), $booking->stay->check_in->format('Y-m-d'), $wpdb->prefix . 'amst_accommodation_service_periods', $booking->property_id, $booking->stay->check_out->format('Y-m-d'), $booking->stay->check_in->format('Y-m-d'), $wpdb->prefix . 'amst_accommodation_service_periods', $booking->property_id, $booking->stay->check_out->format('Y-m-d'), $booking->stay->check_in->format('Y-m-d'), $wpdb->prefix . CalendarSyncStorage::BLOCKS_TABLE, $booking->stay->check_out->format('Y-m-d'), $booking->stay->check_in->format('Y-m-d'), $wpdb->prefix . 'amst_accommodations', $booking->property_id, $booking->accommodation_type_id), \ARRAY_A);
        $options = \array_map(fn(array $row): array => $this->map_option_row($row), \is_array($rows) ? $rows : array());
        return \array_map(static function (array $option): array {
            unset($option['sort_order']);
            return $option;
        }, $this->ranker->rank($options));
    }
    /**
     * Select a queue page in ascending order.
     *
     * @param UnassignedBookingCriteria $criteria Queue filters.
     * @param int                       $type_id   Optional type or zero.
     * @param string                    $status    Optional status.
     * @param string                    $search_like Escaped LIKE value.
     * @param string                    $email_fingerprint Exact email fingerprint.
     * @param string                    $order_column Safe order column.
     * @param int                       $limit     Page size.
     * @param int                       $offset    Page offset.
     *
     * @return array<int,array<string,mixed>>
     */
    private function select_unassigned_asc(UnassignedBookingCriteria $criteria, int $type_id, string $status, string $search_like, string $email_fingerprint, string $order_column, int $limit, int $offset): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT b.id, b.booking_number, b.guest_id, b.accommodation_type_id,\n\t\t\t\t\tb.check_in, b.check_out, b.status, b.source, b.updated_at,\n\t\t\t\t\tg.first_name, g.last_name, g.pii_encrypted, t.name AS accommodation_type_name\n\t\t\t\tFROM %i b\n\t\t\t\t\tLEFT JOIN %i g ON g.id = b.guest_id AND g.deleted_at IS NULL\n\t\t\t\t\tLEFT JOIN %i t ON t.id = b.accommodation_type_id AND t.deleted_at IS NULL\n\t\t\t\tWHERE b.property_id = %d AND b.accommodation_id IS NULL AND b.deleted_at IS NULL\n\t\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\t\tAND (%d = 0 OR b.accommodation_type_id = %d)\n\t\t\t\t\tAND (%s = '' OR b.status = %s)\n\t\t\t\t\tAND (%s = '' OR b.check_in = NULLIF(%s, ''))\n\t\t\t\t\tAND (%s = '' OR b.booking_number LIKE %s OR t.name LIKE %s\n\t\t\t\t\t\tOR (%s != '' AND g.email_fingerprint = %s)\n\t\t\t\t\t\tOR (COALESCE(g.pii_encrypted, 0) = 0 AND (g.first_name LIKE %s OR g.last_name LIKE %s)))\n\t\t\t\tORDER BY b.%i ASC, b.id ASC LIMIT %d OFFSET %d", $wpdb->prefix . 'amst_bookings', $wpdb->prefix . 'amst_guests', $wpdb->prefix . 'amst_accommodation_types', $criteria->property_id, $type_id, $type_id, $status, $status, $criteria->check_in_date ?? '', $criteria->check_in_date ?? '', $criteria->search, $search_like, $search_like, $email_fingerprint, $email_fingerprint, $search_like, $search_like, $order_column, $limit, $offset), \ARRAY_A);
        return \is_array($rows) ? $rows : array();
    }
    /**
     * Select a queue page in descending order.
     *
     * @param UnassignedBookingCriteria $criteria Queue filters.
     * @param int                       $type_id   Optional type or zero.
     * @param string                    $status    Optional status.
     * @param string                    $search_like Escaped LIKE value.
     * @param string                    $email_fingerprint Exact email fingerprint.
     * @param string                    $order_column Safe order column.
     * @param int                       $limit     Page size.
     * @param int                       $offset    Page offset.
     *
     * @return array<int,array<string,mixed>>
     */
    private function select_unassigned_desc(UnassignedBookingCriteria $criteria, int $type_id, string $status, string $search_like, string $email_fingerprint, string $order_column, int $limit, int $offset): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare("SELECT b.id, b.booking_number, b.guest_id, b.accommodation_type_id,\n\t\t\t\tb.check_in, b.check_out, b.status, b.source, b.updated_at,\n\t\t\t\tg.first_name, g.last_name, g.pii_encrypted, t.name AS accommodation_type_name\n\t\t\tFROM %i b\n\t\t\t\tLEFT JOIN %i g ON g.id = b.guest_id AND g.deleted_at IS NULL\n\t\t\t\tLEFT JOIN %i t ON t.id = b.accommodation_type_id AND t.deleted_at IS NULL\n\t\t\tWHERE b.property_id = %d AND b.accommodation_id IS NULL AND b.deleted_at IS NULL\n\t\t\t\tAND b.status IN ('tentative','confirmed','checked_in')\n\t\t\t\tAND (b.status != 'tentative' OR b.hold_expires_at IS NULL OR b.hold_expires_at > UTC_TIMESTAMP())\n\t\t\t\tAND (%d = 0 OR b.accommodation_type_id = %d)\n\t\t\t\tAND (%s = '' OR b.status = %s)\n\t\t\t\tAND (%s = '' OR b.check_in = NULLIF(%s, ''))\n\t\t\t\tAND (%s = '' OR b.booking_number LIKE %s OR t.name LIKE %s\n\t\t\t\t\tOR (%s != '' AND g.email_fingerprint = %s)\n\t\t\t\t\tOR (COALESCE(g.pii_encrypted, 0) = 0 AND (g.first_name LIKE %s OR g.last_name LIKE %s)))\n\t\t\tORDER BY b.%i DESC, b.id DESC LIMIT %d OFFSET %d", $wpdb->prefix . 'amst_bookings', $wpdb->prefix . 'amst_guests', $wpdb->prefix . 'amst_accommodation_types', $criteria->property_id, $type_id, $type_id, $status, $status, $criteria->check_in_date ?? '', $criteria->check_in_date ?? '', $criteria->search, $search_like, $search_like, $email_fingerprint, $email_fingerprint, $search_like, $search_like, $order_column, $limit, $offset), \ARRAY_A);
        return \is_array($rows) ? $rows : array();
    }
    /**
     * Build an exact encrypted-email search value when applicable.
     *
     * @param string $search Search input.
     */
    private function search_email_fingerprint(string $search): string
    {
        return \false !== \filter_var($search, \FILTER_VALIDATE_EMAIL) ? $this->guest_mapper->fingerprint_for_email($search) : '';
    }
    /**
     * Map one queue row.
     *
     * @param array<string,mixed> $row Database row.
     *
     * @return array<string,mixed>
     */
    private function map_unassigned_row(array $row): array
    {
        $check_in = new DateTimeImmutable((string) $row['check_in'], new DateTimeZone('UTC'));
        $check_out = new DateTimeImmutable((string) $row['check_out'], new DateTimeZone('UTC'));
        $version = new DateTimeImmutable((string) $row['updated_at'], new DateTimeZone('UTC'));
        return array('id' => (int) $row['id'], 'booking_number' => (string) $row['booking_number'], 'version' => $version->format('Y-m-d\TH:i:s\Z'), 'guest' => array('id' => (int) $row['guest_id'], 'name' => $this->guest_mapper->guest_name_from_row($row)), 'accommodation_type' => array('id' => (int) $row['accommodation_type_id'], 'name' => (string) ($row['accommodation_type_name'] ?? '')), 'check_in' => $check_in->format('Y-m-d'), 'check_out' => $check_out->format('Y-m-d'), 'nights' => (int) $check_in->diff($check_out)->days, 'status' => (string) $row['status'], 'source' => (string) $row['source']);
    }
    /**
     * Map one room option and attach shared eligibility.
     *
     * @param array<string,mixed> $row Database row.
     *
     * @return array<string,mixed>
     */
    private function map_option_row(array $row): array
    {
        $evaluation = $this->policy->evaluate((bool) $row['out_of_order'], (bool) $row['has_overlap'], (bool) $row['out_of_service'], (bool) $row['external_block']);
        return array_merge(['accommodation_id' => (int) $row['id'], 'accommodation_number' => (string) $row['accommodation_number'], 'floor' => null !== $row['floor'] ? (string) $row['floor'] : null, 'housekeeping_status' => (string) $row['housekeeping_status'], 'sort_order' => (int) $row['sort_order']], $evaluation);
    }
    /**
     * Fallback when a paged row no longer belongs to the summary snapshot.
     *
     * @return array<string,mixed>
     */
    private function empty_assignment_summary(): array
    {
        return array('state' => 'blocked', 'assignable_count' => 0, 'warning_count' => 0, 'blocked_count' => 0, 'recommended_accommodation' => null);
    }
}
