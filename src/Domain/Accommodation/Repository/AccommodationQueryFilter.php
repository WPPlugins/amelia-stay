<?php

/**
 * Filter DTO for accommodation listing.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Accommodation\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\ValueObject\HousekeepingStatus;
use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Query parameters for accommodation repository find methods.
 */
final class AccommodationQueryFilter
{
    public const ORDER_SORT_ASC = 'sort_order ASC';
    public const ORDER_SORT_DESC = 'sort_order DESC';
    /**
     * Filter by lifecycle status (active|inactive), or null for all non-deleted.
     *
     * @var string|null
     * @readonly
     */
    private ?string $status;
    /**
     * Filter by housekeeping status, or null for any.
     *
     * @var string|null
     * @readonly
     */
    private ?string $housekeeping_status;
    /**
     * Filter by floor label, or null for any.
     *
     * @var string|null
     * @readonly
     */
    private ?string $floor;
    /**
     * Filter by accommodation type id, or null for any.
     *
     * @var int|null
     * @readonly
     */
    private ?int $accommodation_type_id;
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
     * @param string|null $status               Optional lifecycle status filter.
     * @param string|null $housekeeping_status Optional housekeeping filter.
     * @param string|null $floor                Optional floor filter.
     * @param int|null    $accommodation_type_id         Optional accommodation type id filter.
     * @param int         $limit                Page size.
     * @param int         $offset               SQL offset.
     * @param string      $order_by             Whitelisted order.
     *
     * @throws \InvalidArgumentException When invalid.
     */
    public function __construct(?string $status = null, ?string $housekeeping_status = null, ?string $floor = null, ?int $accommodation_type_id = null, int $limit = 50, int $offset = 0, string $order_by = self::ORDER_SORT_ASC)
    {
        self::assert_non_negative_pagination($limit, $offset);
        self::assert_order_by_allowed($order_by);
        $status = self::normalize_status_filter($status);
        $housekeeping_status = self::normalize_housekeeping_filter($housekeeping_status);
        $floor = self::normalize_floor_filter($floor);
        $accommodation_type_id = self::normalize_accommodation_type_id_filter($accommodation_type_id);
        $this->status = $status;
        $this->housekeeping_status = $housekeeping_status;
        $this->floor = $floor;
        $this->accommodation_type_id = $accommodation_type_id;
        $this->limit = $limit;
        $this->offset = $offset;
        $this->order_by = $order_by;
    }
    /**
     * Reject negative pagination inputs.
     *
     * @param int $limit  Page size.
     * @param int $offset SQL offset.
     *
     * @throws \InvalidArgumentException When limit or offset is negative.
     */
    private static function assert_non_negative_pagination(int $limit, int $offset): void
    {
        if ($limit < 0) {
            throw new \InvalidArgumentException('AccommodationQueryFilter limit cannot be negative.');
        }
        if ($offset < 0) {
            throw new \InvalidArgumentException('AccommodationQueryFilter offset cannot be negative.');
        }
    }
    /**
     * Ensure order_by is a whitelisted fragment.
     *
     * @param string $order_by Requested order.
     *
     * @throws \InvalidArgumentException When not whitelisted.
     */
    private static function assert_order_by_allowed(string $order_by): void
    {
        $allowed_order = array(self::ORDER_SORT_ASC, self::ORDER_SORT_DESC);
        if (!\in_array($order_by, $allowed_order, \true)) {
            throw new \InvalidArgumentException('AccommodationQueryFilter order_by is not allowed.');
        }
    }
    /**
     * Normalize lifecycle status filter.
     *
     * @param string|null $status Raw status or null.
     *
     * @return string|null
     *
     * @throws \InvalidArgumentException When not active/inactive/null.
     */
    private static function normalize_status_filter(?string $status): ?string
    {
        $allowed_status = array(LifecycleStatus::Active()->value, LifecycleStatus::Inactive()->value);
        if (null !== $status && !\in_array($status, $allowed_status, \true)) {
            throw new \InvalidArgumentException('AccommodationQueryFilter status must be active, inactive, or null.');
        }
        return $status;
    }
    /**
     * Normalize housekeeping status filter.
     *
     * @param string|null $housekeeping_status Raw value or null.
     *
     * @return string|null
     *
     * @throws \InvalidArgumentException When invalid.
     */
    private static function normalize_housekeeping_filter(?string $housekeeping_status): ?string
    {
        if (null === $housekeeping_status) {
            return null;
        }
        $hk = \trim($housekeeping_status);
        $hk_allowed = array(HousekeepingStatus::Clean()->value, HousekeepingStatus::Dirty()->value, HousekeepingStatus::Inspected()->value);
        if (!\in_array($hk, $hk_allowed, \true)) {
            throw new \InvalidArgumentException('AccommodationQueryFilter housekeeping_status is invalid.');
        }
        return $hk;
    }
    /**
     * Normalize floor filter (blank becomes null).
     *
     * @param string|null $floor Raw floor or null.
     *
     * @return string|null
     */
    private static function normalize_floor_filter(?string $floor): ?string
    {
        if (null !== $floor && '' === \trim($floor)) {
            return null;
        }
        return $floor;
    }
    /**
     * Normalize optional accommodation type id filter.
     *
     * @param int|null $accommodation_type_id Raw id or null.
     *
     * @return int|null
     *
     * @throws \InvalidArgumentException When not positive.
     */
    private static function normalize_accommodation_type_id_filter(?int $accommodation_type_id): ?int
    {
        if (null !== $accommodation_type_id && $accommodation_type_id < 1) {
            throw new \InvalidArgumentException('AccommodationQueryFilter accommodation_type_id must be positive or null.');
        }
        return $accommodation_type_id;
    }
    /**
     * Lifecycle status filter.
     */
    public function status(): ?string
    {
        return $this->status;
    }
    /**
     * Housekeeping status filter.
     */
    public function housekeeping_status(): ?string
    {
        return $this->housekeeping_status;
    }
    /**
     * Floor filter.
     */
    public function floor(): ?string
    {
        return $this->floor;
    }
    /**
     * Accommodation type id filter.
     */
    public function accommodation_type_id(): ?int
    {
        return $this->accommodation_type_id;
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
