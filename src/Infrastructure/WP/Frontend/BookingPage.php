<?php

/**
 * The site's plugin-created booking page.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Port\BookingPageUrlInterface;
/** Resolves URLs at request time, never while activation switches sites. */
final class BookingPage implements BookingPageUrlInterface
{
    /** Autoloaded id and one-time lazy installation marker. */
    public const OPTION = 'ameliastay_booking_page_id';
    /** Ownership marker used for adoption and uninstall. */
    public const META_KEY = '_ameliastay_booking_page';
    /** Published page id, regardless of where a page builder stores its content. */
    public function id(): ?int
    {
        $id = (int) \get_option(self::OPTION, 0);
        $page = $id > 0 ? \get_post($id) : null;
        return $page instanceof \WP_Post && 'page' === $page->post_type && 'publish' === $page->post_status ? $page->ID : null;
    }
    /** Published permalink, or null when the stored target cannot be visited. */
    public function url(): ?string
    {
        $id = $this->id();
        $url = null === $id ? null : \get_permalink($id);
        return is_string($url) && '' !== $url ? $url : null;
    }
}
