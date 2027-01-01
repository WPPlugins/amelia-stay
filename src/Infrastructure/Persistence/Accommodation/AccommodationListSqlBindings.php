<?php

/**
 * Prepared-statement bind values for accommodation listing queries.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Persistence\Accommodation;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Accommodation\Repository\AccommodationQueryFilter;
/**
 * Immutable bind set shared by accommodation list SQL variants.
 */
final class AccommodationListSqlBindings
{
    /**
     * 1 when filtering by lifecycle status.
     *
     * @var int
     */
    public int $has_status;
    /**
     * Status value when filter active.
     *
     * @var string
     */
    public string $status_val;
    /**
     * 1 when filtering by housekeeping.
     *
     * @var int
     */
    public int $has_hk;
    /**
     * Housekeeping value when filter active.
     *
     * @var string
     */
    public string $hk_val;
    /**
     * 1 when filtering by floor.
     *
     * @var int
     */
    public int $has_floor;
    /**
     * Floor value when filter active.
     *
     * @var string
     */
    public string $floor_val;
    /**
     * 1 when filtering by accommodation type id (property scope).
     *
     * @var int
     */
    public int $has_filter_rt;
    /**
     * Accommodation type id when filter active.
     *
     * @var int
     */
    public int $filter_rt_id;
    /**
     * Max rows.
     *
     * @var int
     */
    public int $limit;
    /**
     * SQL offset.
     *
     * @var int
     */
    public int $offset;
    /**
     * Utility class.
     */
    private function __construct()
    {
    }
    /**
     * Build from a domain filter DTO.
     *
     * @param AccommodationQueryFilter $filter Query filter.
     */
    public static function from_filter(AccommodationQueryFilter $filter): self
    {
        $b = new self();
        $b->has_status = null !== $filter->status() ? 1 : 0;
        $b->status_val = (string) ($filter->status() ?? '');
        $b->has_hk = null !== $filter->housekeeping_status() ? 1 : 0;
        $b->hk_val = (string) ($filter->housekeeping_status() ?? '');
        $b->has_floor = null !== $filter->floor() ? 1 : 0;
        $b->floor_val = (string) ($filter->floor() ?? '');
        $b->has_filter_rt = null !== $filter->accommodation_type_id() ? 1 : 0;
        $b->filter_rt_id = (int) ($filter->accommodation_type_id() ?? 0);
        $b->limit = \max(1, $filter->limit());
        $b->offset = \max(0, $filter->offset());
        return $b;
    }
}
