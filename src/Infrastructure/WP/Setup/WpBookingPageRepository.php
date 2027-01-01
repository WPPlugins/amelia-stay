<?php

/**
 * The booking page as a WordPress page.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Setup;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Setup\Port\BookingPageRepositoryInterface;
use AmeliaStay\Domain\Setup\ValueObject\BookingPage;
use AmeliaStay\Infrastructure\WP\Frontend\BookingPage as PluginBookingPage;
use AmeliaStay\Infrastructure\WP\Frontend\BookingPageInserter;
use RuntimeException;
use WP_Post;
/**
 * Prefer the page created by setup, remembered in `ameliastay_setup_pages`. Otherwise use
 * the plugin's booking page. Trashed and deleted pages are ignored.
 */
final class WpBookingPageRepository implements BookingPageRepositoryInterface
{
    /** Option holding the setup's pages: `{ booking_page_id: int, property_id: int }`. */
    public const OPTION = 'ameliastay_setup_pages';
    public const NOTICE_DISMISSED_OPTION = 'ameliastay_booking_page_notice_dismissed';
    /**
     * {@inheritDoc}
     */
    public function find(): ?BookingPage
    {
        $post = self::stored_post();
        if (null !== $post) {
            return self::page($post, \true);
        }
        $post = self::plugin_post();
        return null === $post ? null : self::page($post, \false);
    }
    /**
     * Whether any published content guests can open carries the booking shortcode or one of its blocks.
     * Password-protected content does not count: the form is not rendered there.
     *
     * @param int $except Page left out of the search; 0 for none.
     * @return bool
     */
    public function has_published_form(int $except = 0): bool
    {
        global $wpdb;
        $found = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts}\n\t\t\t\tWHERE post_status = 'publish'\n\t\t\t\tAND ID <> %d\n\t\t\t\tAND post_password = ''\n\t\t\t\tAND post_type NOT IN ( 'revision', 'attachment', 'nav_menu_item' )\n\t\t\t\tAND ( post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s )\n\t\t\t\tLIMIT 1", $except, '%' . $wpdb->esc_like('[ameliastay_booking') . '%', '%' . $wpdb->esc_like('[ameliastay_accommodation') . '%', '%' . $wpdb->esc_like('wp:ameliastay/booking') . '%', '%' . $wpdb->esc_like('wp:ameliastay/accommodation') . '%', '%' . $wpdb->esc_like('ameliastay/divi-booking') . '%', '%' . $wpdb->esc_like('ameliastay/divi-accommodation') . '%'));
        return null !== $found;
    }
    /**
     * Whether the booking page notice was dismissed for the site.
     *
     * @return bool
     */
    public function is_notice_dismissed(): bool
    {
        return '1' === (string) \get_option(self::NOTICE_DISMISSED_OPTION, '');
    }
    /**
     * Remember the dismissal site-wide, for every user. It has its own option, so a concurrent
     * write of the page pointer can neither lose it nor be lost to it.
     *
     * @return void
     */
    public function dismiss_notice(): void
    {
        \update_option(self::NOTICE_DISMISSED_OPTION, '1', \false);
    }
    /**
     * {@inheritDoc}
     *
     * @param int $property_id Property the form books.
     *
     * @throws RuntimeException When WordPress refuses to create the page.
     */
    public function create(int $property_id): BookingPage
    {
        self::require_page_permission(\current_user_can('edit_pages'));
        $id = BookingPageInserter::insert(BookingPage::STATUS_DRAFT, self::shortcode($property_id), array('post_author' => \get_current_user_id()));
        if (\is_wp_error($id) || !\is_int($id) || $id < 1) {
            throw new RuntimeException('The booking page could not be created.');
        }
        $pages = self::stored();
        $pages['booking_page_id'] = $id;
        $pages['property_id'] = $property_id;
        \update_option(self::OPTION, $pages, \false);
        // Unremembered, the page would be created again on the next try: take it back instead.
        if ((int) (self::stored()['booking_page_id'] ?? 0) !== $id) {
            \wp_delete_post($id, \true);
            throw new RuntimeException('The booking page could not be remembered.');
        }
        \update_option(PluginBookingPage::OPTION, $id, \true);
        $post = \get_post($id);
        if (!$post instanceof WP_Post) {
            throw new RuntimeException('The booking page could not be read back.');
        }
        return self::page($post, \true);
    }
    /**
     * {@inheritDoc}
     *
     * @param BookingPage $page Page.
     *
     * @throws RuntimeException When WordPress refuses to publish the page.
     */
    public function publish(BookingPage $page): BookingPage
    {
        if (!$page->can_publish()) {
            return $page;
        }
        self::require_page_permission(\current_user_can('publish_pages') && \current_user_can('edit_post', $page->id));
        $result = \wp_update_post(array('ID' => $page->id, 'post_status' => BookingPage::STATUS_PUBLISH), \true);
        $post = \is_wp_error($result) ? null : \get_post($page->id);
        if (!$post instanceof WP_Post) {
            throw new RuntimeException('The booking page could not be published.');
        }
        return self::page($post, (int) (self::stored()['booking_page_id'] ?? 0) === $page->id);
    }
    /**
     * {@inheritDoc}
     *
     * @param BookingPage $page        Page.
     * @param int         $property_id Property the form books.
     *
     * @throws RuntimeException When WordPress refuses to update the page.
     */
    public function books_property(BookingPage $page, int $property_id): BookingPage
    {
        $pages = self::stored();
        if ((int) ($pages['booking_page_id'] ?? 0) !== $page->id || (int) ($pages['property_id'] ?? 0) === $property_id) {
            return $page;
        }
        self::require_page_permission(\current_user_can('edit_post', $page->id));
        $result = \wp_update_post(array('ID' => $page->id, 'post_content' => self::shortcode($property_id)), \true);
        $post = \is_wp_error($result) ? null : \get_post($page->id);
        if (!$post instanceof WP_Post) {
            throw new RuntimeException('The booking page could not be updated.');
        }
        $pages['property_id'] = $property_id;
        \update_option(self::OPTION, $pages, \false);
        return self::page($post, \true);
    }
    /**
     * {@inheritDoc}
     *
     * A user who may not delete pages leaves it in place, still remembered: the next setup points it
     * at the new property.
     *
     * @param BookingPage $page Page.
     *
     * @throws RuntimeException When WordPress keeps the page.
     */
    public function discard(BookingPage $page): void
    {
        if ((int) (self::stored()['booking_page_id'] ?? 0) !== $page->id) {
            return;
        }
        if (!\current_user_can('delete_post', $page->id)) {
            return;
        }
        \wp_delete_post($page->id, \true);
        // Still there: keep pointing at it, so a later discard or the setup can still find it.
        if (null !== \get_post($page->id)) {
            throw new RuntimeException('The booking page could not be deleted.');
        }
        if ((int) \get_option(PluginBookingPage::OPTION) === $page->id) {
            \update_option(PluginBookingPage::OPTION, 0, \true);
        }
        $pages = self::stored();
        unset($pages['booking_page_id'], $pages['property_id']);
        if (array() === $pages) {
            \delete_option(self::OPTION);
        } else {
            \update_option(self::OPTION, $pages, \false);
        }
    }
    /**
     * Plugin settings access is not enough to change WordPress pages: a hotel manager role has none of
     * the page capabilities.
     *
     * @param bool $allowed Whether WordPress allows the change to the current user.
     *
     * @throws DomainException When it does not.
     */
    private static function require_page_permission(bool $allowed): void
    {
        if (!$allowed) {
            // The literal code, not a constant: the escaping sniff reads every argument of a throw.
            throw new DomainException(\esc_html__('Your WordPress role cannot edit pages. Ask an administrator to open this step and set up the booking page.', 'amelia-stay'), 'ameliastay_setup_page_forbidden', 403);
        }
    }
    /**
     * The booking form's shortcode for a property.
     *
     * @param int $property_id Property.
     */
    private static function shortcode(int $property_id): string
    {
        return '[ameliastay_booking property_id="' . $property_id . '"]';
    }
    /**
     * The stored option, as an array.
     *
     * @return array<string,mixed>
     */
    private static function stored(): array
    {
        $pages = \get_option(self::OPTION, array());
        return \is_array($pages) ? $pages : array();
    }
    /**
     * The remembered page's post, when it still is a page that is not trashed.
     */
    private static function stored_post(): ?WP_Post
    {
        return self::page_post((int) (self::stored()['booking_page_id'] ?? 0));
    }
    /** The plugin's page, when it still exists outside the trash. */
    private static function plugin_post(): ?WP_Post
    {
        return self::page_post((int) \get_option(PluginBookingPage::OPTION, 0));
    }
    /**
     * Read a page in any status except trash.
     *
     * @param int $id Page id.
     */
    private static function page_post(int $id): ?WP_Post
    {
        $post = $id > 0 ? \get_post($id) : null;
        if (!$post instanceof WP_Post || 'page' !== $post->post_type || 'trash' === $post->post_status) {
            return null;
        }
        return $post;
    }
    /**
     * The page value of a post.
     *
     * @param WP_Post $post          Post.
     * @param bool    $setup_created Whether setup created the page.
     */
    private static function page(WP_Post $post, bool $setup_created): BookingPage
    {
        $permalink = \get_permalink($post);
        $preview = \get_preview_post_link($post);
        $edit = \get_edit_post_link($post->ID, 'raw');
        $property_id = $setup_created ? (int) (self::stored()['property_id'] ?? 0) : 0;
        return new BookingPage((int) $post->ID, (string) $post->post_status, \is_string($permalink) ? $permalink : '', \is_string($preview) ? $preview : '', \is_string($edit) ? $edit : '', $property_id > 0 ? $property_id : null, !$setup_created);
    }
}
