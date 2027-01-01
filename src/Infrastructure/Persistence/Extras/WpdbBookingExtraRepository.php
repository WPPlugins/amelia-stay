<?php

/**
 * Property-scoped extras snapshots.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Extras;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\BookingException;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use AmeliaStay\Domain\Extras\Repository\BookingExtraRepositoryInterface;
use AmeliaStay\Domain\Extras\ValueObject\BookingExtraLine;
use AmeliaStay\Domain\Extras\ValueObject\BookingExtraLines;
use AmeliaStay\Domain\Extras\ValueObject\ExtraChargeType;
use AmeliaStay\Domain\Extras\ValueObject\ExtraTerms;
use AmeliaStay\Infrastructure\Persistence\Schema\ModuleTables;
/** Reads the lines as the booking recorded them. A site that never had extras has no table for them. */
final class WpdbBookingExtraRepository implements BookingExtraRepositoryInterface
{
    /**
     * @var object|null
     * @readonly
     */
    private ?object $database = null;
    /**
     * @var LoggerInterface|null
     * @readonly
     */
    private ?LoggerInterface $logger = null;
    /**
     * Whether the table exists, by site prefix; asked once per request.
     *
     * @var array<string,bool>
     */
    private array $tables = array();
    /**
     * Resolve the current blog connection when omitted.
     *
     * @param object|null          $database Database adapter.
     * @param LoggerInterface|null $logger Application logger.
     */
    public function __construct(?object $database = null, ?LoggerInterface $logger = null)
    {
        $this->database = $database;
        $this->logger = $logger;
    }
    /**
     * Read without joining the mutable catalogue.
     *
     * @param int  $property_id Property id.
     * @param int  $booking_id Booking id.
     * @param bool $display Allow stored totals on read-only surfaces.
     * @throws \RuntimeException On invalid input or failure.
     */
    public function find_by_booking(int $property_id, int $booking_id, bool $display = \false): BookingExtraLines
    {
        $wpdb = $this->database ?? $GLOBALS['wpdb'];
        $this->tables[$wpdb->prefix] ??= ModuleTables::exists($wpdb, 'booking_extras');
        if (!$this->tables[$wpdb->prefix]) {
            return BookingExtraLines::none();
        }
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND booking_id = %d ORDER BY sort_order, id', $wpdb->prefix . 'amst_booking_extras', $property_id, $booking_id), \ARRAY_A);
        if ('' !== $wpdb->last_error) {
            throw new \RuntimeException('Cannot read booking extras.');
        }
        return new BookingExtraLines(array_map(fn(array $row): BookingExtraLine => $this->hydrate($row, $display), $rows));
    }
    /**
     * Restore the original net or gross catalogue price from the frozen unit.
     *
     * @param array<string,mixed> $row Booking line.
     * @param bool                $display Allow stored totals on read-only surfaces.
     * @throws BookingException When the totals disagree on a write.
     */
    private function hydrate(array $row, bool $display): BookingExtraLine
    {
        $gross = (int) $row['unit_price_cents'];
        $tax = (int) $row['unit_tax_cents'];
        $inclusive = (bool) $row['tax_inclusive'];
        $terms = new ExtraTerms(isset($row['extra_id']) ? (int) $row['extra_id'] : null, $row['name'], ExtraChargeType::from($row['charge_type']), $inclusive ? $gross : $gross - $tax, isset($row['tax_rate']) ? (int) str_replace('.', '', $row['tax_rate']) : null, $inclusive, (bool) $row['charge_children']);
        $line = new BookingExtraLine((int) $row['id'], $terms, (int) $row['quantity'], (int) $row['persons'], (int) $row['nights'], $gross, $tax, (int) $row['sort_order'], array('max_quantity' => (int) ($row['max_quantity'] ?? BookingExtraLine::MAX_QUANTITY), 'amount_cents' => (int) $row['amount_cents'], 'tax_amount_cents' => (int) $row['tax_amount_cents']));
        try {
            $line->assert_consistent();
        } catch (BookingException $error) {
            if (!$display) {
                throw $error;
            }
            ($nullsafeVariable1 = $this->logger) ? $nullsafeVariable1->warning($error->getMessage(), array('booking_extra_id' => $line->id)) : null;
        }
        return $line;
    }
}
