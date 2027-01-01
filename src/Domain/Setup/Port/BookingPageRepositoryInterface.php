<?php

/**
 * Where the setup's booking page lives.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Domain\Setup\Port;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Setup\ValueObject\BookingPage;
/**
 * The page that holds the site's booking form, whether installed by the plugin or created in setup.
 */
interface BookingPageRepositoryInterface
{
    /**
     * The setup-created page if available, otherwise the plugin's page, or null if neither is available.
     */
    public function find(): ?BookingPage;
    /**
     * Whether guests can reach the booking form on any published page or post.
     *
     * @param int $except Page left out of the search; 0 for none.
     * @return bool
     */
    public function has_published_form(int $except = 0): bool;
    /**
     * Whether the "guests cannot book yet" notice was dismissed for the whole site.
     *
     * @return bool
     */
    public function is_notice_dismissed(): bool;
    /**
     * Hide the "guests cannot book yet" notice for every user, for good.
     *
     * @return void
     */
    public function dismiss_notice(): void;
    /**
     * Create the page as a draft holding the booking form of a property, and remember it.
     *
     * @param int $property_id Property the form books.
     */
    public function create(int $property_id): BookingPage;
    /**
     * Make the page live.
     *
     * @param BookingPage $page Page.
     */
    public function publish(BookingPage $page): BookingPage;
    /**
     * Point a setup-created page at the given property if needed. An adopted page is returned as is.
     *
     * @param BookingPage $page        Page.
     * @param int         $property_id Property the form books.
     */
    public function books_property(BookingPage $page, int $property_id): BookingPage;
    /**
     * Delete and forget the setup-created page (demo data removal). Keep an adopted page.
     *
     * @param BookingPage $page Page.
     */
    public function discard(BookingPage $page): void;
}
