<?php

/**
 * Installs the site's booking page on activation or once during a beta upgrade.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Persistence\DatabaseEngine;
use AmeliaStay\Infrastructure\WP\Frontend\BookingPage;
use AmeliaStay\Infrastructure\WP\Frontend\BookingPageInserter;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use Throwable;
/** The option is both a page pointer and the marker of the one-time lazy step. */
final class BookingPageBootstrap
{
    /**
     * Prevent reentrant creation on the same database connection.
     *
     * @var array<string, bool>
     */
    private static array $creating = array();
    /** Register on init, after WordPress has initialized its rewrite service. */
    public static function register_hooks(): void
    {
        \add_action('init', array(self::class, 'ensure'));
    }
    /** Create a page only for sites that have never attempted installation. */
    public static function ensure(): void
    {
        if (\false !== \get_option(BookingPage::OPTION, \false)) {
            return;
        }
        self::install_once(\true);
    }
    /** Activation keeps a live stored page, even if its content or visibility was edited. */
    public static function install(): void
    {
        self::install_once(\false);
    }
    /**
     * Serialize activation and lazy creation, including discovery and the option claim.
     *
     * @param bool $lazy Whether only the first installation attempt may run.
     */
    private static function install_once(bool $lazy): void
    {
        global $wpdb;
        $key = 'ameliastay_booking_page_' . md5((string) $wpdb->get_var('SELECT DATABASE()') . ':' . $wpdb->options);
        if (isset(self::$creating[$key]) || !self::lock($wpdb, $key)) {
            return;
        }
        self::$creating[$key] = \true;
        try {
            // Another connection may have created the page since the initial option read.
            foreach (array(BookingPage::OPTION, 'alloptions', 'notoptions') as $option) {
                \wp_cache_delete($option, 'options');
            }
            if ($lazy && (\false !== \get_option(BookingPage::OPTION, \false) || !\add_option(BookingPage::OPTION, 0, '', \true))) {
                return;
            }
            self::keep_or_create();
        } finally {
            unset(self::$creating[$key]);
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $key));
        }
    }
    /**
     * Take the named lock. SQLite has none; the option claim and the page marker still apply there.
     *
     * @param \wpdb  $wpdb WordPress database connection.
     * @param string $key  Lock name.
     */
    private static function lock(\wpdb $wpdb, string $key): bool
    {
        $locked = (string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $key));
        return '1' === $locked || DatabaseEngine::is_sqlite($wpdb);
    }
    /** Keep an edited live page or recover the ownership-marked replacement. */
    private static function keep_or_create(): void
    {
        $id = (int) \get_option(BookingPage::OPTION, 0);
        $page = $id > 0 ? \get_post($id) : null;
        if ($page instanceof \WP_Post && 'page' === $page->post_type && 'trash' !== $page->post_status) {
            return;
        }
        self::adopt_or_create();
    }
    /** Recover a marked live page before creating another. */
    private static function adopt_or_create(): void
    {
        $pages = \get_posts(array('post_type' => 'page', 'post_status' => array('publish', 'draft', 'private', 'pending', 'future'), 'meta_key' => BookingPage::META_KEY, 'orderby' => 'ID', 'order' => 'ASC', 'numberposts' => 1, 'fields' => 'ids'));
        if (array() !== $pages) {
            \update_option(BookingPage::OPTION, (int) $pages[0], \true);
            return;
        }
        $id = BookingPageInserter::insert('publish', "<!-- wp:shortcode -->\n[ameliastay_booking]\n<!-- /wp:shortcode -->", array('comment_status' => 'closed', 'ping_status' => 'closed'));
        if (\is_wp_error($id)) {
            \update_option(BookingPage::OPTION, 0, \true);
            self::log($id);
            return;
        }
        \update_option(BookingPage::OPTION, $id, \true);
    }
    /**
     * A page insert failure must not prevent plugin activation.
     *
     * @param \WP_Error $error Insert failure.
     */
    private static function log(\WP_Error $error): void
    {
        try {
            ContainerFactory::get_container()->get(LoggerInterface::class)->error('Amelia Stay: booking page creation failed', array('error' => $error->get_error_message()));
        } catch (Throwable $_) {
            \wp_trigger_error(__METHOD__, \esc_html__('Amelia Stay: booking page could not be created.', 'amelia-stay'));
        }
    }
}
