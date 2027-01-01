<?php

/**
 * Amenity query filter.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Amenity\Repository;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\ValueObject\AmenityApplicability;
/**
 * Whitelisted catalog list filters.
 */
final class AmenityQueryFilter
{
    /**
     * @var int
     * @readonly
     */
    private int $limit = 20;
    /**
     * @var int
     * @readonly
     */
    private int $offset = 0;
    /**
     * @var string|null
     * @readonly
     */
    private ?string $search = null;
    /**
     * @var int|null
     * @readonly
     */
    private ?int $category_id = null;
    /**
     * @var bool|null
     * @readonly
     */
    private ?bool $is_system = null;
    /**
     * @var string
     * @readonly
     */
    private string $order_by = 'sort_order ASC';
    /**
     * @var int|null
     * @readonly
     */
    private ?int $usage_property_id = null;
    /**
     * @var string|null
     * @readonly
     */
    private ?string $assignable_to = null;
    private const ORDERS = array('sort_order ASC', 'sort_order DESC', 'name ASC', 'name DESC', 'category ASC', 'category DESC', 'usage ASC', 'usage DESC');
    /**
     * Constructor.
     *
     * @param int         $limit             Page size.
     * @param int         $offset            Row offset.
     * @param string|null $search            Search term.
     * @param int|null    $category_id       Category filter.
     * @param bool|null   $is_system         System/custom filter.
     * @param string      $order_by          Whitelisted order.
     * @param int|null    $usage_property_id Usage property id.
     * @param string|null $assignable_to     Optional assignment target.
     * @throws \InvalidArgumentException When filter values are invalid.
     */
    public function __construct(int $limit = 20, int $offset = 0, ?string $search = null, ?int $category_id = null, ?bool $is_system = null, string $order_by = 'sort_order ASC', ?int $usage_property_id = null, ?string $assignable_to = null)
    {
        $this->limit = $limit;
        $this->offset = $offset;
        $this->search = $search;
        $this->category_id = $category_id;
        $this->is_system = $is_system;
        $this->order_by = $order_by;
        $this->usage_property_id = $usage_property_id;
        $this->assignable_to = $assignable_to;
        $targets = array(AmenityApplicability::PROPERTY, AmenityApplicability::ACCOMMODATION_TYPE);
        if ($limit < 0 || $offset < 0 || !in_array($order_by, self::ORDERS, \true) || null !== $assignable_to && !in_array($assignable_to, $targets, \true)) {
            throw new \InvalidArgumentException('Invalid amenity query filter.');
        }
    }
    /**
     * Page size.
     */
    public function limit(): int
    {
        return $this->limit;
    }
    /**
     * Row offset.
     */
    public function offset(): int
    {
        return $this->offset;
    }
    /**
     * Search term.
     */
    public function search(): ?string
    {
        return null === $this->search || '' === trim($this->search) ? null : trim($this->search);
    }
    /**
     * Category filter.
     */
    public function category_id(): ?int
    {
        return $this->category_id;
    }
    /**
     * System/custom filter.
     */
    public function is_system(): ?bool
    {
        return $this->is_system;
    }
    /**
     * Whitelisted order clause.
     */
    public function order_by(): string
    {
        return $this->order_by;
    }
    /**
     * Property used for optional usage counts.
     */
    public function usage_property_id(): ?int
    {
        return $this->usage_property_id;
    }
    /** Optional assignment target. */
    public function assignable_to(): ?string
    {
        return $this->assignable_to;
    }
}
