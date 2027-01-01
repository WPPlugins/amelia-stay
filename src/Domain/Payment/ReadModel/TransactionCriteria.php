<?php

/**
 * Transactions list filters.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Payment\ReadModel;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
/**
 * Property-scoped filters for the Finance → Transactions list and summary.
 *
 * Date filters are inclusive property-local calendar dates, converted to a
 * half-open UTC range on the stored transaction time.
 */
final class TransactionCriteria
{
    /**
     * @var int
     * @readonly
     */
    public int $property_id;
    /**
     * @var string
     * @readonly
     */
    public string $timezone;
    /**
     * @var array<string, mixed>
     * @readonly
     */
    public array $filters = array();
    public const TYPES = array('payment', 'deposit', 'refund');
    public const METHODS = array('card', 'paypal', 'woocommerce', 'cash', 'external_terminal', 'bank_transfer');
    public const STATUSES = array('pending', 'completed', 'failed', 'refunded', 'partially_refunded', 'voided');
    /**
     * Inclusive local start date (Y-m-d) or ''.
     *
     * @var string
     * @readonly
     */
    public string $date_from;
    /**
     * Inclusive local end date (Y-m-d) or ''.
     *
     * @var string
     * @readonly
     */
    public string $date_to;
    /**
     * Transaction types.
     *
     * @var string[]
     * @readonly
     */
    public array $types;
    /**
     * Payment methods.
     *
     * @var string[]
     * @readonly
     */
    public array $methods;
    /**
     * Transaction statuses.
     *
     * @var string[]
     * @readonly
     */
    public array $statuses;
    /**
     * Booking number, guest or gateway reference.
     *
     * @var string
     * @readonly
     */
    public string $search;
    /**
     * Sort column: transaction_date or amount.
     *
     * @var string
     * @readonly
     */
    public string $order_by;
    /**
     * Sort direction: asc or desc.
     *
     * @var string
     * @readonly
     */
    public string $order;
    /**
     * Restrict to these record ids.
     *
     * @var int[]
     * @readonly
     */
    public array $ids;
    /**
     * Restrict to refunds of this payment (0 = no restriction).
     *
     * @var int
     * @readonly
     */
    public int $parent_id;
    /**
     * Restrict to payments of the last 30 days that could not be verified because their
     * gateway was not available (reason `gateway_unavailable`).
     *
     * @var bool
     * @readonly
     */
    public bool $unverified;
    /**
     * Constructor.
     *
     * @param int                 $property_id Property scope.
     * @param string              $timezone    Property timezone.
     * @param array<string,mixed> $filters     date_from, date_to, types, methods, statuses, search, order_by, order, ids, parent_id, unverified.
     *
     * @throws InvalidArgumentException When a filter value is invalid.
     */
    public function __construct(int $property_id, string $timezone, array $filters = array())
    {
        $this->property_id = $property_id;
        $this->timezone = $timezone;
        $this->filters = $filters;
        if ($property_id < 1) {
            throw new InvalidArgumentException('A property is required.');
        }
        $this->date_from = (string) ($filters['date_from'] ?? '');
        $this->date_to = (string) ($filters['date_to'] ?? '');
        $this->types = self::subset($filters['types'] ?? array(), self::TYPES);
        $this->methods = self::subset($filters['methods'] ?? array(), self::METHODS);
        $this->statuses = self::subset($filters['statuses'] ?? array(), self::STATUSES);
        $this->search = \trim((string) ($filters['search'] ?? ''));
        $this->order_by = self::subset(array($filters['order_by'] ?? 'transaction_date'), array('transaction_date', 'amount'))[0];
        $this->order = self::subset(array($filters['order'] ?? 'desc'), array('asc', 'desc'))[0];
        $this->ids = \array_values(\array_map('intval', (array) ($filters['ids'] ?? array())));
        $this->parent_id = (int) ($filters['parent_id'] ?? 0);
        $this->unverified = \true === ($filters['unverified'] ?? \false);
        $this->utc_from();
        $this->utc_to();
    }
    /**
     * Same filters without sorting, for totals across all matching records.
     */
    public function for_summary(): self
    {
        $filters = $this->filters;
        unset($filters['order_by'], $filters['order']);
        return new self($this->property_id, $this->timezone, $filters);
    }
    /**
     * Restrict to records by id, or to refunds of one payment.
     *
     * @param int[] $ids       Record ids.
     * @param int   $parent_id Payment whose refunds are wanted.
     */
    public function only(array $ids, int $parent_id = 0): self
    {
        return new self($this->property_id, $this->timezone, array('ids' => $ids, 'parent_id' => $parent_id, 'order' => 'asc'));
    }
    /**
     * Only the payments of the last 30 days that could not be verified, without other filters.
     */
    public function unverified_only(): self
    {
        return new self($this->property_id, $this->timezone, array('unverified' => \true));
    }
    /**
     * Start of the range in UTC (Y-m-d H:i:s), or '' when open.
     *
     * @throws InvalidArgumentException When the date is malformed.
     */
    public function utc_from(): string
    {
        return $this->utc_bound($this->date_from, \false);
    }
    /**
     * Exclusive end of the range in UTC (Y-m-d H:i:s), or '' when open.
     *
     * @throws InvalidArgumentException When the date is malformed.
     */
    public function utc_to(): string
    {
        return $this->utc_bound($this->date_to, \true);
    }
    /**
     * Convert a local calendar date to a UTC boundary.
     *
     * @param string $date     Local date (Y-m-d) or ''.
     * @param bool   $next_day Use the start of the following day (exclusive end).
     *
     * @throws InvalidArgumentException When the date is malformed.
     */
    private function utc_bound(string $date, bool $next_day): string
    {
        if ('' === $date) {
            return '';
        }
        $local = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone($this->timezone));
        if (\false === $local || $local->format('Y-m-d') !== $date) {
            throw new InvalidArgumentException('Dates must use YYYY-MM-DD.');
        }
        return ($next_day ? $local->modify('+1 day') : $local)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
    /**
     * Values from an allowed list.
     *
     * @param mixed    $values  Requested values.
     * @param string[] $allowed Allowed values.
     * @return string[]
     *
     * @throws InvalidArgumentException When a value is not allowed.
     */
    private static function subset($values, array $allowed): array
    {
        $values = \array_values(\array_map('strval', (array) $values));
        if (array() !== \array_diff($values, $allowed)) {
            throw new InvalidArgumentException('Unknown filter value.');
        }
        return $values;
    }
}
