<?php

/**
 * Query object for guest booking history rows.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Guest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\BookingAmountOwed;
use AmeliaStay\Domain\Booking\ValueObject\BookingPaymentCondition;
use AmeliaStay\Domain\Booking\ValueObject\BookingStatus;
use AmeliaStay\Domain\Guest\ReadModel\GuestBookingDisplayDetails;
use AmeliaStay\Domain\Guest\ReadModel\GuestBookingHistoryPage;
use AmeliaStay\Domain\Guest\ReadModel\GuestBookingSummary;
/**
 * Reads paginated booking history rows for the guest admin drawer.
 */
final class GuestBookingHistoryQuery
{
    /**
     * Run query.
     *
     * @param object $wpdb             WordPress database object.
     * @param string $bookings_table   Bookings table.
     * @param string $payments_table   Payments table.
     * @param string $properties_table Properties table.
     * @param string $accommodation_types_table Accommodation types table.
     * @param int    $guest_id         Guest id.
     * @param int    $page             Page number.
     * @param int    $per_page         Items per page.
     * @param string $obligations_table Booking obligations table (fees and balance adjustments).
     *
     * @return GuestBookingHistoryPage
     */
    public static function run(object $wpdb, string $bookings_table, string $payments_table, string $properties_table, string $accommodation_types_table, int $guest_id, int $page, int $per_page, string $obligations_table): GuestBookingHistoryPage
    {
        $page = \max(1, $page);
        $per_page = \min(100, \max(1, $per_page));
        $offset = ($page - 1) * $per_page;
        $total = self::count_rows($wpdb, $bookings_table, $guest_id);
        $rows = self::fetch_rows($wpdb, $bookings_table, $payments_table, $properties_table, $accommodation_types_table, $guest_id, $per_page, $offset, $obligations_table);
        return new GuestBookingHistoryPage(self::map_rows($rows), $total, $page, $per_page);
    }
    /**
     * Count rows.
     *
     * @param object $wpdb           WordPress database object.
     * @param string $bookings_table Bookings table.
     * @param int    $guest_id       Guest id.
     */
    private static function count_rows(object $wpdb, string $bookings_table, int $guest_id): int
    {
        return (int) $wpdb->get_var($wpdb->prepare('SELECT COUNT(*) FROM %i WHERE guest_id = %d AND deleted_at IS NULL', $bookings_table, $guest_id));
    }
    /**
     * Fetch rows.
     *
     * @param object $wpdb             WordPress database object.
     * @param string $bookings_table   Bookings table.
     * @param string $payments_table   Payments table.
     * @param string $properties_table Properties table.
     * @param string $accommodation_types_table Accommodation types table.
     * @param int    $guest_id         Guest id.
     * @param int    $per_page         Items per page.
     * @param int    $offset           Offset.
     * @param string $obligations_table Booking obligations table.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function fetch_rows(object $wpdb, string $bookings_table, string $payments_table, string $properties_table, string $accommodation_types_table, int $guest_id, int $per_page, int $offset, string $obligations_table): array
    {
        $rows = $wpdb->get_results($wpdb->prepare("SELECT b.id, b.property_id, b.booking_number, b.check_in, b.check_out, b.total_amount_cents, b.status, b.currency, pay.payment_amount_cents, pay.refunded_amount_cents, pay.retained_amount_cents, pay.settlement_reason, p.name AS property_name, p.timezone AS property_timezone, rt.name AS accommodation_type_name, COALESCE(obl.fee_cents, 0) AS fee_cents, COALESCE(obl.adjustment_cents, 0) AS adjustment_cents\n\t\t\tFROM %i b\n\t\t\tLEFT JOIN (\n\t\t\t\tSELECT booking_id,\n\t\t\t\t\tCOALESCE(SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN amount_cents ELSE 0 END), 0) AS payment_amount_cents,\n\t\t\t\t\tCOALESCE(SUM(CASE WHEN kind = 'refund' AND status = 'succeeded' THEN amount_cents ELSE 0 END), 0) AS refunded_amount_cents,\n\t\t\t\t\tCOALESCE(SUM(CASE WHEN kind = 'payment' AND status = 'succeeded' THEN retained_amount_cents ELSE 0 END), 0) AS retained_amount_cents,\n\t\t\t\t\tCASE\n\t\t\t\t\t\tWHEN SUM(CASE WHEN settlement_reason = %s THEN 1 ELSE 0 END) > 0 THEN %s\n\t\t\t\t\t\tWHEN SUM(CASE WHEN settlement_reason = %s THEN 1 ELSE 0 END) > 0 THEN %s\n\t\t\t\t\t\tWHEN SUM(CASE WHEN settlement_reason = %s THEN 1 ELSE 0 END) > 0 THEN %s\n\t\t\t\t\t\tELSE %s\n\t\t\t\t\tEND AS settlement_reason\n\t\t\t\tFROM %i\n\t\t\t\tWHERE deleted_at IS NULL\n\t\t\t\tGROUP BY booking_id\n\t\t\t) pay ON pay.booking_id = b.id\n\t\t\tLEFT JOIN (\n\t\t\t\tSELECT booking_id, property_id,\n\t\t\t\t\tSUM(CASE WHEN kind <> 'balance_adjustment' THEN amount_cents ELSE 0 END) AS fee_cents,\n\t\t\t\t\tSUM(CASE WHEN kind = 'balance_adjustment' THEN amount_cents ELSE 0 END) AS adjustment_cents\n\t\t\t\tFROM %i\n\t\t\t\tGROUP BY booking_id, property_id\n\t\t\t) obl ON obl.booking_id = b.id AND obl.property_id = b.property_id\n\t\t\tLEFT JOIN %i p ON p.id = b.property_id\n\t\t\tLEFT JOIN %i rt ON rt.id = b.accommodation_type_id AND rt.property_id = b.property_id\n\t\t\tWHERE b.guest_id = %d AND b.deleted_at IS NULL\n\t\t\tORDER BY b.check_in DESC\n\t\t\t\tLIMIT %d OFFSET %d", $bookings_table, 'cancellation_penalty', 'cancellation_penalty', 'no_show_fee', 'no_show_fee', 'refunded', 'refunded', 'none', $payments_table, $obligations_table, $properties_table, $accommodation_types_table, $guest_id, $per_page, $offset), \ARRAY_A);
        return \is_array($rows) ? $rows : array();
    }
    /**
     * Map rows.
     *
     * @param array<int, array<string, mixed>> $rows Raw rows.
     *
     * @return GuestBookingSummary[]
     */
    private static function map_rows(array $rows): array
    {
        $items = array();
        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $items[] = self::summary_from_row($row);
        }
        return $items;
    }
    /**
     * Map one row to a read model.
     *
     * @param array<string, mixed> $row Raw row.
     */
    private static function summary_from_row(array $row): GuestBookingSummary
    {
        $summary = new GuestBookingSummary((int) $row['id'], (int) $row['property_id'], (string) $row['check_in'], self::nullable_string($row, 'check_out'), (int) $row['total_amount_cents'], (string) $row['status'], self::display_details_from_row($row));
        return $summary->with_payment_display(self::display_amount_cents($row), self::display_amount_label($row), self::nullable_int($row, 'payment_amount_cents'), self::int_or_zero($row, 'refunded_amount_cents'), self::int_or_zero($row, 'retained_amount_cents'), self::string_or_default($row, 'settlement_reason', 'none'), self::payment_condition($row));
    }
    /**
     * Resolve the Calendar-compatible payment condition for confirmed bookings.
     *
     * @param array<string, mixed> $row Raw row.
     */
    private static function payment_condition(array $row): ?string
    {
        if ('confirmed' !== self::string_or_default($row, 'status', '')) {
            return null;
        }
        $condition = new BookingPaymentCondition((int) $row['total_amount_cents'], self::int_or_zero($row, 'payment_amount_cents'), self::int_or_zero($row, 'refunded_amount_cents'), self::int_or_zero($row, 'adjustment_cents'));
        return $condition->payment_condition();
    }
    /**
     * Display details from row.
     *
     * @param array<string, mixed> $row Raw row.
     */
    private static function display_details_from_row(array $row): GuestBookingDisplayDetails
    {
        return new GuestBookingDisplayDetails(self::nullable_string($row, 'property_name'), self::nullable_string($row, 'accommodation_type_name'), self::nullable_string($row, 'booking_number'), self::nullable_string($row, 'currency'), self::nullable_string($row, 'property_timezone'));
    }
    /**
     * Resolve amount shown in booking history.
     *
     * A cancelled or no-show booking shows the fee it owes, paid or not, the
     * obligation the bookings list compares payments with; other bookings show
     * their total.
     *
     * @param array<string, mixed> $row Raw row.
     */
    private static function display_amount_cents(array $row): int
    {
        $owed = self::fee_owed_cents($row);
        return $owed ?? (int) $row['total_amount_cents'];
    }
    /**
     * Resolve amount meaning label.
     *
     * A cancellation fee that retained payments cover reads "retained"; any other
     * fee owed, paid or not, carries the `no_show_fee` key, whose label reads "fee".
     *
     * @param array<string, mixed> $row Raw row.
     */
    private static function display_amount_label(array $row): ?string
    {
        $cancelled = 'cancelled' === self::string_or_default($row, 'status', '');
        $owed = self::fee_owed_cents($row) ?? 0;
        if ($owed > 0) {
            return $cancelled && self::int_or_zero($row, 'retained_amount_cents') >= $owed ? 'retained' : 'no_show_fee';
        }
        return $cancelled && self::int_or_zero($row, 'payment_amount_cents') > 0 ? 'refunded' : null;
    }
    /**
     * Fee a cancelled or no-show booking owes; null for other bookings.
     *
     * @param array<string, mixed> $row Raw row.
     */
    private static function fee_owed_cents(array $row): ?int
    {
        $status = BookingStatus::tryFrom(self::string_or_default($row, 'status', ''));
        if (null === $status || !BookingAmountOwed::owes_fees($status)) {
            return null;
        }
        $owed = new BookingAmountOwed($status, (int) $row['total_amount_cents'], self::int_or_zero($row, 'fee_cents'), self::int_or_zero($row, 'adjustment_cents'));
        return $owed->amount_cents;
    }
    /**
     * Nullable string field.
     *
     * @param array<string, mixed> $row Row.
     * @param string               $key Key.
     */
    private static function nullable_string(array $row, string $key): ?string
    {
        return isset($row[$key]) ? (string) $row[$key] : null;
    }
    /**
     * String field with default.
     *
     * @param array<string, mixed> $row Row.
     * @param string               $key Key.
     * @param string               $fallback Fallback.
     */
    private static function string_or_default(array $row, string $key, string $fallback): string
    {
        return isset($row[$key]) ? (string) $row[$key] : $fallback;
    }
    /**
     * Nullable integer field.
     *
     * @param array<string, mixed> $row Row.
     * @param string               $key Key.
     */
    private static function nullable_int(array $row, string $key): ?int
    {
        return isset($row[$key]) ? (int) $row[$key] : null;
    }
    /**
     * Integer field with zero default.
     *
     * @param array<string, mixed> $row Row.
     * @param string               $key Key.
     */
    private static function int_or_zero(array $row, string $key): int
    {
        return isset($row[$key]) ? (int) $row[$key] : 0;
    }
}
