<?php

/**
 * Filter DTO for rate plan listing.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\RatePlan\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Shared\ValueObject\LifecycleStatus;
/**
 * Query parameters for {@see RatePlanRepositoryInterface::find_by_property()}.
 */
final class RatePlanQueryFilter
{
    public const ORDER_SORT_ASC = 'asc';
    public const ORDER_SORT_DESC = 'desc';
    /**
     * Filter by status (active|inactive), or null for all non-deleted.
     *
     * @var string|null
     */
    private ?string $status;
    /**
     * Filter by is_public flag, or null for all.
     *
     * @var bool|null
     */
    private ?bool $is_public;
    /**
     * Max rows.
     *
     * @var int
     */
    private int $limit;
    /**
     * Offset.
     *
     * @var int
     */
    private int $offset;
    /**
     * Sort direction for `sort_order` (whitelist: asc|desc).
     *
     * @var string
     */
    private string $order_by;
    /**
     * Constructor.
     *
     * @param string|null $status    Optional status filter.
     * @param bool|null   $is_public Optional public visibility filter.
     * @param int         $limit     Page size.
     * @param int         $offset    SQL offset.
     * @param string      $order_by  Whitelisted sort direction (`asc` or `desc`).
     *
     * @throws \InvalidArgumentException When arguments are invalid.
     */
    public function __construct(?string $status = null, ?bool $is_public = null, int $limit = 20, int $offset = 0, string $order_by = self::ORDER_SORT_ASC)
    {
        if ($limit < 0) {
            throw new \InvalidArgumentException('RatePlanQueryFilter limit cannot be negative.');
        }
        if ($offset < 0) {
            throw new \InvalidArgumentException('RatePlanQueryFilter offset cannot be negative.');
        }
        $allowed_order = array(self::ORDER_SORT_ASC, self::ORDER_SORT_DESC);
        if (!\in_array($order_by, $allowed_order, \true)) {
            throw new \InvalidArgumentException('RatePlanQueryFilter order_by is not allowed.');
        }
        $allowed_status = array(LifecycleStatus::Active()->value, LifecycleStatus::Inactive()->value);
        if (null !== $status && !\in_array($status, $allowed_status, \true)) {
            throw new \InvalidArgumentException('RatePlanQueryFilter status must be \'active\', \'inactive\' or null.');
        }
        $this->status = $status;
        $this->is_public = $is_public;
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
     * Is public filter.
     */
    public function is_public(): ?bool
    {
        return $this->is_public;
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
     * Sort direction (`asc` or `desc`).
     */
    public function order_by(): string
    {
        return $this->order_by;
    }
}
