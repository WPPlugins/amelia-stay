<?php

/**
 * Localized amenity catalog query.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Amenity;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Entity\Amenity;
use AmeliaStay\Domain\Amenity\Repository\AmenityCollection;
use AmeliaStay\Domain\Amenity\Repository\AmenityCategoryRepositoryInterface;
use AmeliaStay\Domain\Amenity\Repository\AmenityQueryFilter;
use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Amenity\ValueObject\AmenityApplicability;
use AmeliaStay\Infrastructure\WP\Translations\Pages\Property\AmenityLabels;
/**
 * Applies presentation-aware filtering before catalog pagination.
 */
final class AmenityCatalogQuery
{
    /**
     * @var AmenityRepositoryInterface
     * @readonly
     */
    private AmenityRepositoryInterface $amenities;
    /**
     * @var AmenityCategoryRepositoryInterface
     * @readonly
     */
    private AmenityCategoryRepositoryInterface $categories;
    /**
     * Constructor.
     *
     * @param AmenityRepositoryInterface         $amenities Amenity repository.
     * @param AmenityCategoryRepositoryInterface $categories Category repository.
     */
    public function __construct(AmenityRepositoryInterface $amenities, AmenityCategoryRepositoryInterface $categories)
    {
        $this->amenities = $amenities;
        $this->categories = $categories;
    }
    /**
     * Find one localized result page and its pre-pagination total.
     *
     * @param AmenityQueryFilter $filter Query filters.
     * @param string             $locale Authenticated administrator locale.
     * @return array{items: AmenityCollection, total: int, usage_counts: array<int, int>}
     */
    public function find_page(AmenityQueryFilter $filter, string $locale): array
    {
        $items = array_values(array_filter($this->amenities->find_catalog()->all(), fn(Amenity $amenity): bool => $this->matches($amenity, $filter, $locale)));
        $usage_counts = $this->usage_counts($items, $filter->usage_property_id());
        $category_catalog = $this->category_catalog($locale);
        $this->sort($items, $filter, $locale, $category_catalog, $usage_counts);
        $page_items = array_slice($items, $filter->offset(), $filter->limit());
        return array('items' => new AmenityCollection($page_items), 'total' => count($items), 'usage_counts' => $this->page_usage_counts($page_items, $usage_counts));
    }
    /**
     * Determine whether one amenity matches structural and visible-name filters.
     *
     * @param Amenity            $amenity Amenity definition.
     * @param AmenityQueryFilter $filter  Query filters.
     * @param string             $locale  Administrator locale.
     */
    private function matches(Amenity $amenity, AmenityQueryFilter $filter, string $locale): bool
    {
        if (null !== $filter->category_id() && $filter->category_id() !== $amenity->category_id()) {
            return \false;
        }
        if (null !== $filter->is_system() && $filter->is_system() !== $amenity->is_system()) {
            return \false;
        }
        $applicability = new AmenityApplicability((string) $amenity->to_array()['applicability']);
        if (null !== $filter->assignable_to() && !$applicability->allows($filter->assignable_to())) {
            return \false;
        }
        $search = $filter->search();
        return null === $search || $this->contains($this->visible_name($amenity, $locale), $search);
    }
    /**
     * Search a translated label case-insensitively when multibyte support exists.
     *
     * @param string $label  Visible label.
     * @param string $search Search term.
     */
    private function contains(string $label, string $search): bool
    {
        if (function_exists('mb_stripos')) {
            return \false !== mb_stripos($label, $search, 0, 'UTF-8');
        }
        return \false !== stripos($label, $search);
    }
    /**
     * Sort definitions using the same names returned by REST.
     *
     * @param Amenity[]                                                      $items  Amenity definitions.
     * @param AmenityQueryFilter                                             $filter Query filters.
     * @param string                                                         $locale         Administrator locale.
     * @param array{names: array<int, string>, sort_orders: array<int, int>} $category_catalog Category presentation metadata keyed by id.
     * @param array<int, int>                                                $usage_counts     Property usage counts keyed by amenity id.
     */
    private function sort(array &$items, AmenityQueryFilter $filter, string $locale, array $category_catalog, array $usage_counts): void
    {
        [$column, $direction] = explode(' ', $filter->order_by(), 2);
        usort($items, function (Amenity $left, Amenity $right) use ($column, $direction, $locale, $category_catalog, $usage_counts): int {
            if ('name' === $column) {
                $comparison = strnatcasecmp($this->visible_name($left, $locale), $this->visible_name($right, $locale));
            } elseif ('category' === $column) {
                $comparison = strnatcasecmp($category_catalog['names'][$left->category_id()] ?? '', $category_catalog['names'][$right->category_id()] ?? '');
            } elseif ('usage' === $column) {
                $comparison = ($usage_counts[(int) $left->id()] ?? 0) <=> ($usage_counts[(int) $right->id()] ?? 0);
            } else {
                $comparison = ($category_catalog['sort_orders'][$left->category_id()] ?? \PHP_INT_MAX) <=> ($category_catalog['sort_orders'][$right->category_id()] ?? \PHP_INT_MAX);
                if (0 === $comparison) {
                    $comparison = (int) $left->to_array()['sort_order'] <=> (int) $right->to_array()['sort_order'];
                }
            }
            if (0 === $comparison) {
                $comparison = (int) $left->id() <=> (int) $right->id();
            }
            return 'DESC' === $direction ? -$comparison : $comparison;
        });
    }
    /**
     * Load usage counts once for the complete filtered result before pagination.
     *
     * @param Amenity[] $items       Filtered amenities.
     * @param int|null  $property_id Optional property context.
     * @return array<int, int>
     */
    private function usage_counts(array $items, ?int $property_id): array
    {
        if (null === $property_id || array() === $items) {
            return array();
        }
        return $this->amenities->usage_counts(array_map(static fn(Amenity $amenity): int => (int) $amenity->id(), $items), $property_id);
    }
    /**
     * Build localized category presentation metadata keyed by category id.
     *
     * @param string $locale Administrator locale.
     * @return array{names: array<int, string>, sort_orders: array<int, int>}
     */
    private function category_catalog(string $locale): array
    {
        $names = array();
        $sort_orders = array();
        foreach ($this->categories->find_all() as $category) {
            $data = $category->to_array();
            $category_id = (int) $data['id'];
            $names[$category_id] = AmenityLabels::label((string) $data['slug'], (string) $data['name'], $locale);
            $sort_orders[$category_id] = (int) $data['sort_order'];
        }
        return array('names' => $names, 'sort_orders' => $sort_orders);
    }
    /**
     * Keep only counts needed for the current response page.
     *
     * @param Amenity[]       $items        Page items.
     * @param array<int, int> $usage_counts Complete count map.
     * @return array<int, int>
     */
    private function page_usage_counts(array $items, array $usage_counts): array
    {
        $page_counts = array();
        foreach ($items as $amenity) {
            $id = (int) $amenity->id();
            $page_counts[$id] = $usage_counts[$id] ?? 0;
        }
        return $page_counts;
    }
    /**
     * Resolve the visible name for filtering, ordering, and presentation.
     *
     * @param Amenity $amenity Amenity definition.
     * @param string  $locale  Administrator locale.
     */
    private function visible_name(Amenity $amenity, string $locale): string
    {
        return AmenityLabels::display_name($amenity, $locale);
    }
}
