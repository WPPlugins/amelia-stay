<?php

/**
 * Filter DTO for property listing.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Property\Repository;

defined( 'ABSPATH' ) || exit;

/**
 * Query parameters for {@see PropertyRepositoryInterface::find_all()}.
 */
final class PropertyQueryFilter
{
    /**
     * Filter by status (active|inactive), or null for all non-deleted.
     *
     * @var string|null
     */
    private ?string $status;
    /**
     * Filter by property type enum value, or null for any.
     *
     * @var string|null
     */
    private ?string $type;
    /**
     * Filter by ISO country code, or null for any.
     *
     * @var string|null
     */
    private ?string $country_code;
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
     * Constructor.
     *
     * @param string|null $status        Optional status filter.
     * @param string|null $type          Optional type filter.
     * @param string|null $country_code  Optional country filter.
     * @param int         $limit         Page size.
     * @param int         $offset        SQL offset.
     *
     * @throws \InvalidArgumentException When limit/offset are negative.
     */
    public function __construct(?string $status = null, ?string $type = null, ?string $country_code = null, int $limit = 20, int $offset = 0)
    {
        if ($limit < 0) {
            throw new \InvalidArgumentException('PropertyQueryFilter limit cannot be negative.');
        }
        if ($offset < 0) {
            throw new \InvalidArgumentException('PropertyQueryFilter offset cannot be negative.');
        }
        $this->status = $status;
        $this->type = $type;
        $this->country_code = $country_code;
        $this->limit = $limit;
        $this->offset = $offset;
    }
    /**
     * Status filter.
     */
    public function status(): ?string
    {
        return $this->status;
    }
    /**
     * Type filter.
     */
    public function type(): ?string
    {
        return $this->type;
    }
    /**
     * Country code filter.
     */
    public function country_code(): ?string
    {
        return $this->country_code;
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
}
