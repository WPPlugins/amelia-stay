<?php

/**
 * WPDB implementation of BookingObligationRepositoryInterface.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Payment\Entity\BookingObligation;
use AmeliaStay\Domain\Payment\Repository\BookingObligationRepositoryInterface;
use AmeliaStay\Domain\Payment\ValueObject\BookingObligationKind;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Domain\Shared\ValueObject\Money;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
/**
 * Persists booking obligations to amst_booking_obligations via $wpdb.
 */
final class WpdbBookingObligationRepository implements BookingObligationRepositoryInterface
{
    private const TABLE = 'amst_booking_obligations';
    /**
     * WordPress database abstraction.
     *
     * @var object
     */
    private object $wpdb;
    /**
     * Fully-qualified table name.
     *
     * @var string
     */
    private string $table;
    /**
     * Constructor.
     *
     * @param object $wpdb WordPress $wpdb instance.
     */
    public function __construct(object $wpdb)
    {
        $this->wpdb = $wpdb;
        $this->table = $wpdb->prefix . self::TABLE;
    }
    /**
     * {@inheritDoc}
     *
     * @param BookingObligation $obligation New obligation (id null).
     *
     * @throws RuntimeException When the insert fails, including a duplicate key.
     */
    public function add(BookingObligation $obligation): BookingObligation
    {
        if (null !== $obligation->id) {
            throw new RuntimeException('Booking obligations are immutable once stored.');
        }
        $settlement = \wp_json_encode($obligation->settlement);
        if (!\is_string($settlement)) {
            throw new RuntimeException('Failed to encode the booking obligation settlement.');
        }
        $wpdb = $this->wpdb;
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $result = $wpdb->insert($this->table, array('property_id' => $obligation->property_id, 'booking_id' => $obligation->booking_id, 'kind' => $obligation->kind->value, 'amount_cents' => $obligation->amount->amount_cents(), 'currency' => $obligation->amount->currency()->value(), 'idempotency_key' => $obligation->idempotency_key(), 'settlement' => $settlement, 'recorded_by' => $obligation->recorded_by, 'created_at' => $now->format('Y-m-d H:i:s')), array('%d', '%d', '%s', '%d', '%s', '%s', '%s', '%d', '%s'));
        if (\false === $result) {
            throw new RuntimeException('Failed to insert booking obligation: ' . \esc_html((string) $wpdb->last_error));
        }
        \do_action('ameliastay_booking_payment_changed', $obligation->property_id, $obligation->booking_id);
        return $obligation->persisted((int) $wpdb->insert_id, $now);
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws RuntimeException When the query fails.
     */
    public function find_fee(int $property_id, int $booking_id): ?BookingObligation
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND booking_id = %d AND idempotency_key = %s LIMIT 1', $this->table, $property_id, $booking_id, BookingObligation::FEE_KEY_PREFIX . $booking_id), \ARRAY_A);
        $this->assert_query();
        return \is_array($row) ? self::hydrate($row) : null;
    }
    /**
     * {@inheritDoc}
     *
     * @param string $idempotency_key Unique key.
     *
     * @throws RuntimeException When the query fails.
     */
    public function find_by_idempotency_key(string $idempotency_key): ?BookingObligation
    {
        $wpdb = $this->wpdb;
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i WHERE idempotency_key = %s LIMIT 1', $this->table, $idempotency_key), \ARRAY_A);
        $this->assert_query();
        return \is_array($row) ? self::hydrate($row) : null;
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @return list<BookingObligation>
     *
     * @throws RuntimeException When the query fails.
     */
    public function find_adjustments(int $property_id, int $booking_id): array
    {
        $wpdb = $this->wpdb;
        $rows = $wpdb->get_results($wpdb->prepare('SELECT * FROM %i WHERE property_id = %d AND booking_id = %d AND kind = %s ORDER BY created_at DESC, id DESC', $this->table, $property_id, $booking_id, BookingObligationKind::BalanceAdjustment()->value), \ARRAY_A);
        $this->assert_query();
        return \array_map(array(self::class, 'hydrate'), \is_array($rows) ? \array_values($rows) : array());
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws RuntimeException When the query fails.
     */
    public function sum_fees_for_booking(int $property_id, int $booking_id): int
    {
        $wpdb = $this->wpdb;
        $total = $wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(amount_cents), 0) FROM %i WHERE property_id = %d AND booking_id = %d AND kind <> %s', $this->table, $property_id, $booking_id, BookingObligationKind::BalanceAdjustment()->value));
        $this->assert_query();
        return \max(0, (int) $total);
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property scope.
     * @param int $booking_id  Booking id.
     *
     * @throws RuntimeException When the query fails.
     */
    public function sum_adjustments_for_booking(int $property_id, int $booking_id): int
    {
        $wpdb = $this->wpdb;
        $total = $wpdb->get_var($wpdb->prepare('SELECT COALESCE(SUM(amount_cents), 0) FROM %i WHERE property_id = %d AND booking_id = %d AND kind = %s', $this->table, $property_id, $booking_id, BookingObligationKind::BalanceAdjustment()->value));
        $this->assert_query();
        return \max(0, (int) $total);
    }
    /**
     * Map a stored row to the entity.
     *
     * @param array<string, mixed> $row Database row.
     *
     * @throws RuntimeException When the stored kind or settlement is unreadable.
     */
    private static function hydrate(array $row): BookingObligation
    {
        $kind = BookingObligationKind::tryFrom((string) $row['kind']);
        if (null === $kind) {
            throw new RuntimeException('Unknown booking obligation kind.');
        }
        $settlement = \json_decode((string) $row['settlement'], \true);
        return new BookingObligation((int) $row['property_id'], (int) $row['booking_id'], $kind, Money::from_minor_units((int) $row['amount_cents'], new CurrencyCode((string) $row['currency'])), \is_array($settlement) ? $settlement : array(), null === $row['recorded_by'] ? null : (int) $row['recorded_by'], (int) $row['id'], new DateTimeImmutable((string) $row['created_at'], new DateTimeZone('UTC')));
    }
    /**
     * Fail on a database error.
     *
     * @throws RuntimeException When the last query failed.
     */
    private function assert_query(): void
    {
        if ('' !== (string) $this->wpdb->last_error) {
            throw new RuntimeException('Booking obligations could not be loaded.');
        }
    }
}
