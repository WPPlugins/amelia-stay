<?php

/**
 * Transactions list and summary.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Persistence\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Application\Payment\Service\TransactionActionPolicy;
use AmeliaStay\Domain\Payment\ReadModel\TransactionCriteria;
use AmeliaStay\Infrastructure\Persistence\Guest\GuestMapper;
use Generator;
/**
 * Pages and totals come from SQL. With a search term, encrypted guest names
 * cannot be matched by the database, so candidates are verified after
 * decryption and paged here, like the bookings list.
 */
final class TransactionReader
{
    /**
     * @var TransactionLedgerQuery
     */
    private \AmeliaStay\Infrastructure\Persistence\Payment\TransactionLedgerQuery $query;
    /**
     * @var GuestMapper
     */
    private GuestMapper $guests;
    /**
     * @var TransactionActionPolicy
     */
    private TransactionActionPolicy $policy;
    /**
     * Registered gateway contributions.
     *
     * @var PaymentGatewayRegistry
     */
    private PaymentGatewayRegistry $gateways;
    private const BATCH = 500;
    /**
     * Constructor.
     *
     * @param TransactionLedgerQuery      $query  Ledger SQL.
     * @param GuestMapper                 $guests Guest PII decryption.
     * @param TransactionActionPolicy     $policy Which actions a row allows.
     * @param PaymentGatewayRegistry|null $gateways Registered gateway contributions.
     */
    public function __construct(\AmeliaStay\Infrastructure\Persistence\Payment\TransactionLedgerQuery $query, GuestMapper $guests, TransactionActionPolicy $policy, ?PaymentGatewayRegistry $gateways = null)
    {
        $this->query = $query;
        $this->guests = $guests;
        $this->policy = $policy;
        $this->gateways = $gateways ?? ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
    }
    /**
     * One page of list items.
     *
     * @param TransactionCriteria $criteria Filters.
     * @param int                 $page     1-based page.
     * @param int                 $per_page Page size.
     * @return array{items:array<int,array<string,mixed>>,total:int,page:int,per_page:int}
     */
    public function page(TransactionCriteria $criteria, int $page, int $per_page): array
    {
        $mapper = $this->mapper($criteria);
        $offset = ($page - 1) * $per_page;
        if ('' === \trim($criteria->search)) {
            $total = $this->query->aggregate($criteria)['total'];
            $rows = $this->query->rows($criteria, $per_page, $offset);
        } else {
            $total = 0;
            $rows = array();
            foreach ($this->matching($criteria, $mapper) as $row) {
                if ($total >= $offset && \count($rows) < $per_page) {
                    $rows[] = $row;
                }
                ++$total;
            }
        }
        return array('items' => \array_map(array($mapper, 'item'), $rows), 'total' => $total, 'page' => $page, 'per_page' => $per_page);
    }
    /**
     * Net collected, refunded and pending across all records matching the filters.
     *
     * Only records in the property currency are added up. A property whose
     * currency changed keeps older records in their own currency; those are
     * named in excluded_currencies rather than mixed into the totals.
     *
     * @param TransactionCriteria $criteria All list filters, without pagination.
     * @param string              $currency Property currency (ISO 4217).
     * @return array{collected_cents:int,refunded_cents:int,pending_cents:int,excluded_currencies:string[]}
     */
    public function summary(TransactionCriteria $criteria, string $currency): array
    {
        $criteria = $criteria->for_summary();
        $currency = \strtoupper($currency);
        if ('' === \trim($criteria->search)) {
            $totals = $this->query->aggregate($criteria, $currency);
            return array('collected_cents' => $totals['collected'] - $totals['refunded'], 'refunded_cents' => $totals['refunded'], 'pending_cents' => $totals['pending'], 'excluded_currencies' => $totals['other_currencies']);
        }
        $totals = array('collected_cents' => 0, 'refunded_cents' => 0, 'pending_cents' => 0);
        $others = array();
        foreach ($this->matching($criteria, $this->mapper($criteria)) as $row) {
            $row_currency = \strtoupper((string) $row['currency']);
            if ($row_currency !== $currency) {
                $others[$row_currency] = \true;
                continue;
            }
            $bucket = self::bucket($row);
            if (null !== $bucket) {
                $totals[$bucket] += (int) $row['amount_cents'];
            }
        }
        $totals['collected_cents'] -= $totals['refunded_cents'];
        $others = \array_keys($others);
        \sort($others);
        return $totals + array('excluded_currencies' => $others);
    }
    /**
     * Mapper of rows to list items in the property's timezone.
     *
     * @param TransactionCriteria $criteria Filters.
     */
    public function mapper(TransactionCriteria $criteria): \AmeliaStay\Infrastructure\Persistence\Payment\TransactionRowMapper
    {
        return new \AmeliaStay\Infrastructure\Persistence\Payment\TransactionRowMapper($this->guests, $criteria->timezone, $this->policy, $this->gateways);
    }
    /**
     * Payments of the last 30 days that could not be verified because their gateway was not
     * available, whatever the list filters are; the page notice counts them.
     *
     * @param TransactionCriteria $criteria Property scope.
     */
    public function unverified_count(TransactionCriteria $criteria): int
    {
        return $this->query->aggregate($criteria->unverified_only())['total'];
    }
    /**
     * Whether the property has any active booking.
     *
     * @param int $property_id Property scope.
     */
    public function has_bookings(int $property_id): bool
    {
        return $this->query->has_bookings($property_id);
    }
    /**
     * Matching rows in bounded batches, verified against decrypted guest data when searching.
     *
     * @param TransactionCriteria  $criteria Filters.
     * @param TransactionRowMapper $mapper   Row mapper.
     * @return Generator<int,array<string,mixed>>
     */
    public function matching(TransactionCriteria $criteria, \AmeliaStay\Infrastructure\Persistence\Payment\TransactionRowMapper $mapper): Generator
    {
        $search = \trim($criteria->search);
        $offset = 0;
        do {
            $rows = $this->query->rows($criteria, self::BATCH, $offset);
            $count = \count($rows);
            foreach ($rows as $row) {
                if ('' === $search || \false !== \mb_stripos($mapper->search_text($row), $search)) {
                    yield $row;
                }
            }
            $offset += self::BATCH;
        } while (self::BATCH === $count);
    }
    /**
     * Summary bucket of a row, if it counts.
     *
     * @param array<string,mixed> $row Ledger row.
     */
    private static function bucket(array $row): ?string
    {
        if ('refund' === $row['kind']) {
            return 'completed' === $row['tx_status'] ? 'refunded_cents' : null;
        }
        switch ((string) $row['tx_status']) {
            case 'completed':
            case 'refunded':
            case 'partially_refunded':
                return 'collected_cents';
            case 'pending':
                return 'pending_cents';
            default:
                return null;
        }
    }
}
