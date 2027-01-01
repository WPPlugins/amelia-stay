<?php

/**
 * Amenity category entity.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Domain\Amenity\Entity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\AmenityException;
/**
 * Predefined, portfolio-wide amenity category.
 */
final class AmenityCategory
{
    /**
     * @var int
     * @readonly
     */
    private int $id;
    /**
     * @var string
     * @readonly
     */
    private string $slug;
    /**
     * @var string
     * @readonly
     */
    private string $name;
    /**
     * @var string|null
     * @readonly
     */
    private ?string $icon_name;
    /**
     * @var int
     * @readonly
     */
    private int $sort_order;
    /**
     * @var bool
     * @readonly
     */
    private bool $is_system;
    /**
     * Constructor.
     *
     * @param int         $id         Category id.
     * @param string      $slug       Stable slug.
     * @param string      $name       Fallback name.
     * @param string|null $icon_name  Optional icon.
     * @param int         $sort_order Display order.
     * @param bool        $is_system  System flag.
     * @throws AmenityException When category data is invalid.
     */
    public function __construct(int $id, string $slug, string $name, ?string $icon_name, int $sort_order, bool $is_system)
    {
        $this->id = $id;
        $this->slug = $slug;
        $this->name = $name;
        $this->icon_name = $icon_name;
        $this->sort_order = $sort_order;
        $this->is_system = $is_system;
        if ($id < 1 || '' === trim($slug) || '' === trim($name)) {
            throw new AmenityException('Invalid amenity category.', 'ameliastay_amenity_category_invalid', 422);
        }
    }
    /**
     * Reconstitute from a persistence row.
     *
     * @param array<string, mixed> $row Database row.
     */
    public static function from_row(array $row): self
    {
        return new self((int) ($row['id'] ?? 0), (string) ($row['slug'] ?? ''), (string) ($row['name'] ?? ''), isset($row['icon_name']) ? (string) $row['icon_name'] : null, (int) ($row['sort_order'] ?? 0), (bool) ($row['is_system'] ?? \false));
    }
    /**
     * Scalar representation.
     *
     * @return array<string, mixed>
     */
    public function to_array(): array
    {
        return array('id' => $this->id, 'slug' => $this->slug, 'name' => $this->name, 'icon_name' => $this->icon_name, 'sort_order' => $this->sort_order, 'is_system' => $this->is_system);
    }
}
