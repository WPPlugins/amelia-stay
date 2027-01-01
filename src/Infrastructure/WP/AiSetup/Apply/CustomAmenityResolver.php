<?php

/**
 * Custom amenities named in an apply plan.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup\Apply;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Amenity\Entity\Amenity;
use AmeliaStay\Domain\Amenity\Repository\AmenityCategoryRepositoryInterface;
use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Exception\AmenityException;
use AmeliaStay\Infrastructure\WP\Support\SlugFromName;
/**
 * Turns free-text amenity names into catalog slugs, creating a custom amenity (as
 * `POST /admin/amenities` does) for a name the catalog does not have yet. New ones go to the
 * first predefined category ("Room features & comfort"). The slug is derived like the endpoint's
 * ({@see SlugFromName}), so a Cyrillic name ("Сауна") gets a valid catalog slug too.
 */
final class CustomAmenityResolver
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
     * @param AmenityRepositoryInterface         $amenities  Amenity catalog.
     * @param AmenityCategoryRepositoryInterface $categories Predefined categories.
     */
    public function __construct(AmenityRepositoryInterface $amenities, AmenityCategoryRepositoryInterface $categories)
    {
        $this->amenities = $amenities;
        $this->categories = $categories;
    }
    /**
     * Catalog slugs for the names, creating the missing custom amenities.
     *
     * @param array<int,mixed> $names Amenity names.
     *
     * @return list<string>
     *
     * @throws AmenityException When an amenity cannot be created.
     */
    public function slugs(array $names): array
    {
        $slugs = array();
        foreach ($names as $name) {
            $name = \sanitize_text_field((string) $name);
            if ('' === $name) {
                continue;
            }
            $slug = SlugFromName::underscored($name, 'amenity');
            if (null === $this->amenities->find_by_slug($slug)) {
                $this->amenities->save(Amenity::create_custom($this->category_id(), $slug, $name));
            }
            $slugs[] = $slug;
        }
        return \array_values(\array_unique($slugs));
    }
    /**
     * Category for new custom amenities.
     *
     * @throws AmenityException When the catalog has no category.
     */
    private function category_id(): int
    {
        $categories = $this->categories->find_all();
        if (array() === $categories) {
            throw new AmenityException(\esc_html__('Amenity category not found.', 'amelia-stay'), 'ameliastay_amenity_category_not_found', 422);
        }
        return (int) $categories[0]->to_array()['id'];
    }
}
