<?php

/**
 * Filter DTO for accommodation type listing.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\AccommodationType\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Query parameters for {@see AccommodationTypeRepositoryInterface::find_by_property()}.
 */
final class AccommodationTypeQueryFilter
{
    public const ORDER_SORT_ASC = 'sort_order ASC';
    public const ORDER_SORT_DESC = 'sort_order DESC';
    public const ORDER_NAME_ASC = 'name ASC';
    public const ORDER_NAME_DESC = 'name DESC';
    public const ORDER_BASE_OCCUPANCY_ASC = 'base_occupancy ASC';
    public const ORDER_BASE_OCCUPANCY_DESC = 'base_occupancy DESC';
    public const ORDER_MAX_OCCUPANCY_ASC = 'max_occupancy ASC';
    public const ORDER_MAX_OCCUPANCY_DESC = 'max_occupancy DESC';
    public const ORDER_UNIT_COUNT_ASC = 'unit_count ASC';
    public const ORDER_UNIT_COUNT_DESC = 'unit_count DESC';
    public const ORDER_STATUS_ASC = 'status ASC';
    public const ORDER_STATUS_DESC = 'status DESC';
    /**
     * Filter by status (active|inactive), or null for all non-deleted.
     *
     * @var string|null
     * @readonly
     */
    private ?string $status;
    /**
     * Search term applied to name and code, or null.
     *
     * @var string|null
     * @readonly
     */
    private ?string $search;
    /**
     * Max rows.
     *
     * @var int
     * @readonly
     */
    private int $limit;
    /**
     * Offset.
     *
     * @var int
     * @readonly
     */
    private int $offset;
    /**
     * ORDER BY clause (whitelist).
     *
     * @var string
     * @readonly
     */
    private string $order_by;
    /**
     * Constructor.
     *
     * @param string|null $status   Optional status filter.
     * @param int         $limit    Page size.
     * @param int         $offset   SQL offset.
     * @param string      $order_by Whitelisted order.
     * @param string|null $search   Optional search term.
     *
     * @throws \InvalidArgumentException When limit/offset invalid, order not allowed, or status invalid.
     */
    public function __construct(?string $status = null, int $limit = 20, int $offset = 0, string $order_by = self::ORDER_SORT_ASC, ?string $search = null)
    {
        if ($limit < 0) {
            throw new \InvalidArgumentException('AccommodationTypeQueryFilter limit cannot be negative.');
        }
        if ($offset < 0) {
            throw new \InvalidArgumentException('AccommodationTypeQueryFilter offset cannot be negative.');
        }
        $allowed_order = array(self::ORDER_SORT_ASC, self::ORDER_SORT_DESC, self::ORDER_NAME_ASC, self::ORDER_NAME_DESC, self::ORDER_BASE_OCCUPANCY_ASC, self::ORDER_BASE_OCCUPANCY_DESC, self::ORDER_MAX_OCCUPANCY_ASC, self::ORDER_MAX_OCCUPANCY_DESC, self::ORDER_UNIT_COUNT_ASC, self::ORDER_UNIT_COUNT_DESC, self::ORDER_STATUS_ASC, self::ORDER_STATUS_DESC);
        if (!\in_array($order_by, $allowed_order, \true)) {
            throw new \InvalidArgumentException('AccommodationTypeQueryFilter order_by is not allowed.');
        }
        $allowed_status = array(LifecycleStatus::Active()->value, LifecycleStatus::Inactive()->value);
        if (null !== $status && !\in_array($status, $allowed_status, \true)) {
            throw new \InvalidArgumentException('AccommodationTypeQueryFilter status must be \'active\', \'inactive\' or null.');
        }
        $normalized_search = null !== $search ? \trim($search) : null;
        $this->status = $status;
        $this->search = '' !== $normalized_search ? $normalized_search : null;
        $this->limit = $limit;
        $this->offset = $offset;
        $this->order_by = $order_by;
    }
    /**
     * Status filter.
     */
    public function status(): ?string
    {
        return $this->status;
    }
    /**
     * Search term.
     */
    public function search(): ?string
    {
        return $this->search;
    }
    /**
     * Limit.
     */
    public function limit(): int
    {
        return $this->limit;
    }
    /**
     * Offset.
     */
    public function offset(): int
    {
        return $this->offset;
    }
    /**
     * Order by SQL fragment (safe whitelist only).
     */
    public function order_by(): string
    {
        return $this->order_by;
    }
}
