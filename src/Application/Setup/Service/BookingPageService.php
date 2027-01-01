<?php

/**
 * The setup's booking page use cases.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Application\Setup\Service;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Setup\Port\BookingPageRepositoryInterface;
use AmeliaStay\Domain\Setup\ValueObject\BookingPage;
/**
 * One booking page per site: the one activation created, or a draft setup creates when it is gone.
 * `publish` makes the page live and `status` returns the current page.
 */
final class BookingPageService
{
    /**
     * @var BookingPageRepositoryInterface
     * @readonly
     */
    private BookingPageRepositoryInterface $pages;
    /** Error code when there is no page to publish. */
    public const ERROR_NO_PAGE = 'ameliastay_setup_no_booking_page';
    /**
     * Constructor.
     *
     * @param BookingPageRepositoryInterface $pages Page persistence.
     */
    public function __construct(BookingPageRepositoryInterface $pages)
    {
        $this->pages = $pages;
    }
    /**
     * The page, or null when none exists.
     */
    public function status(): ?BookingPage
    {
        return $this->pages->find();
    }
    /**
     * Only a setup-created page can count on status alone. An adopted page may have
     * lost its form or gained a password since activation. A setup page kept from a removed
     * property is not live: guests cannot book there until it is pointed at the current one.
     *
     * @param int|null $property_id The site's property, when it is set up.
     * @return bool
     */
    public function is_live(?int $property_id = null): bool
    {
        $page = $this->pages->find();
        if (null === $page || $page->adopted) {
            return $this->pages->has_published_form();
        }
        if (null !== $property_id && null !== $page->property_id && $page->property_id !== $property_id) {
            return $this->pages->has_published_form($page->id);
        }
        return $page->is_published() || $this->pages->has_published_form();
    }
    /**
     * Whether the dashboard should still warn that guests cannot book.
     *
     * @param int|null $property_id The site's property, when it is set up.
     * @return bool
     */
    public function needs_notice(?int $property_id = null): bool
    {
        return !$this->pages->is_notice_dismissed() && !$this->is_live($property_id);
    }
    /**
     * Hide the booking page notice for every user of the site, for good.
     *
     * @return void
     */
    public function dismiss_notice(): void
    {
        $this->pages->dismiss_notice();
    }
    /**
     * The page, created as a draft when there is none yet: never a second one.
     *
     * @param int $property_id Property the form books.
     */
    public function ensure(int $property_id): BookingPage
    {
        $page = $this->pages->find();
        return null === $page ? $this->pages->create($property_id) : $this->pages->books_property($page, $property_id);
    }
    /**
     * Publish a draft or pending page and leave other statuses unchanged.
     *
     * @throws DomainException When no page exists.
     */
    public function publish(): BookingPage
    {
        $page = $this->pages->find();
        if (null === $page) {
            // The literal code, not the constant: the escaping sniff reads every argument of a throw.
            throw new DomainException(\esc_html__('There is no booking page to publish yet.', 'amelia-stay'), 'ameliastay_setup_no_booking_page', 404);
        }
        return $page->can_publish() ? $this->pages->publish($page) : $page;
    }
    /**
     * Delete the page for good when there is one (or, when `$property_id` is given, only when the
     * page books that property): the demo's page goes with it, while an unrelated page stays.
     *
     * @param int|null $property_id When given, discard only if the page books this property.
     */
    public function discard(?int $property_id = null): void
    {
        $page = $this->pages->find();
        if (null === $page) {
            return;
        }
        if (null !== $property_id && $page->property_id !== $property_id) {
            return;
        }
        $this->pages->discard($page);
    }
}
