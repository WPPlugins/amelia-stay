<?php

/**
 * Booking page creation shared by activation and setup.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

/** Translate the page title and slug in the site's locale, including switched network sites. */
final class BookingPageInserter
{
    /**
     * Insert the booking page and restore the caller's locale.
     *
     * @param string              $status     Initial post status.
     * @param string              $content    Booking form markup.
     * @param array<string,mixed> $attributes Additional post fields supplied by the creator.
     * @return int|\WP_Error Inserted id or WordPress failure.
     */
    public static function insert(string $status, string $content, array $attributes)
    {
        \load_plugin_textdomain(\AMELIA_STAY_DOMAIN, false, dirname(\AMELIA_STAY_PLUGIN_SLUG) . '/languages/');
        $site_locale = \get_locale();
        if (\is_multisite() && \ms_is_switched()) {
            $site_locale = (string) \get_option('WPLANG', '');
            $site_locale = '' === $site_locale ? 'en_US' : $site_locale;
        }
        $switched = \switch_to_locale($site_locale);
        try {
            return \wp_insert_post(array('post_type' => 'page', 'post_status' => $status, 'post_title' => \_x('Book your stay', 'booking page title', 'amelia-stay'), 'post_name' => \sanitize_title(\_x('booking', 'booking page URL slug', 'amelia-stay')), 'post_content' => $content, 'meta_input' => array(\AmeliaStay\Infrastructure\WP\Frontend\BookingPage::META_KEY => '1')) + $attributes, \true);
        } finally {
            if ($switched) {
                \restore_previous_locale();
            }
        }
    }
}
