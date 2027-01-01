<?php

/**
 * Booking page selection and gateway return URLs.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Booking\ValueObject\BookingConfirmationToken;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/** Selects one destination per request, retaining support for page builders. */
final class BookingReturnUrl
{
    /**
     * @var BookingPage
     */
    private \AmeliaStay\Infrastructure\WP\Frontend\BookingPage $page;
    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;
    /** Request cache.
     *
     * @var string|null Resolved unfiltered page URL for this request. */
    private ?string $resolved = null;
    /**
     * Constructor.
     *
     * @param BookingPage     $page Configured published booking page.
     * @param LoggerInterface $logger Fallback diagnostics without tokens.
     */
    public function __construct(\AmeliaStay\Infrastructure\WP\Frontend\BookingPage $page, LoggerInterface $logger)
    {
        $this->page = $page;
        $this->logger = $logger;
    }
    /**
     * Resolve the destination before any booking commit; site hooks cannot break checkout.
     *
     * @param string|null $return_page_url Optional guest page, validated again here.
     */
    public function page_url(?string $return_page_url = null): string
    {
        try {
            $page = \AmeliaStay\Infrastructure\WP\Frontend\ReturnPageUrl::from_input($return_page_url);
            if (null === $page) {
                $this->resolved ??= $this->resolve();
                $page = $this->resolved;
            }
            $page = (string) \apply_filters('ameliastay_booking_page_url', $page);
            if ('' !== trim($page)) {
                return $page;
            }
        } catch (\Throwable $exception) {
            $this->warn('Booking return page could not be resolved; using home.');
        }
        return \home_url('/');
    }
    /**
     * Resolve a page and append its booking's token.
     *
     * @param BookingConfirmationToken $token Booking secret.
     * @param string|null              $return_page_url Optional return page.
     */
    public function for_token(BookingConfirmationToken $token, ?string $return_page_url = null): string
    {
        return $this->with_token($this->page_url($return_page_url), $token);
    }
    /**
     * Append a token without lookups, filters or logging after commit.
     *
     * @param string                   $page_url Already resolved destination.
     * @param BookingConfirmationToken $token Booking secret.
     */
    public function with_token(string $page_url, BookingConfirmationToken $token): string
    {
        return \add_query_arg(array('amst_confirmation' => $token->value()), $page_url);
    }
    /**
     * Diagnostics must never prevent the guest from returning.
     *
     * @param string $message Safe message without the URL or token.
     */
    private function warn(string $message): void
    {
        try {
            $this->logger->warning($message);
        } catch (\Throwable $exception) {
            // A failing logger must not replace the fallback destination.
            return;
        }
    }
    /** Follow D11: configured booking form page, first booking form page, builder page, home. */
    private function resolve(): string
    {
        $id = $this->page->id();
        $page = null === $id ? null : \get_post($id);
        $usable = $page instanceof \WP_Post && '' === $page->post_password;
        if ($usable && \AmeliaStay\Infrastructure\WP\Frontend\BookingContent::has_post_form($page)) {
            return (string) \get_permalink($id);
        }
        $fallback = $this->shortcode_page();
        if (null !== $fallback) {
            $this->warn('Booking return URL fallback step 2: first published shortcode page.');
            return (string) \get_permalink($fallback);
        }
        if ($usable) {
            $this->warn('Booking return URL fallback step 3: configured page builder page.');
            return (string) \get_permalink($id);
        }
        $this->warn('Booking return URL fallback step 4: home page.');
        return \home_url('/');
    }
    /** One prepared lookup, then verify the shortcode, block, Divi 5 module, or Elementor widget rather than its textual prefix. */
    private function shortcode_page(): ?int
    {
        global $wpdb;
        $ids = $wpdb->get_col($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_password = '' AND (post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR post_content LIKE %s OR EXISTS (SELECT 1 FROM {$wpdb->postmeta} pm_mode INNER JOIN {$wpdb->postmeta} pm_data ON pm_data.post_id = pm_mode.post_id AND pm_data.meta_key = '_elementor_data' WHERE pm_mode.post_id = {$wpdb->posts}.ID AND pm_mode.meta_key = '_elementor_edit_mode' AND pm_mode.meta_value = 'builder' AND (pm_data.meta_value LIKE %s OR pm_data.meta_value LIKE %s))) ORDER BY ID ASC LIMIT 20", '%' . $wpdb->esc_like('[ameliastay_booking') . '%', '%' . $wpdb->esc_like('[ameliastay_accommodation') . '%', '%' . $wpdb->esc_like('<!-- wp:' . \AmeliaStay\Infrastructure\WP\Frontend\BookingContent::BLOCK_NAME) . '%', '%' . $wpdb->esc_like('<!-- wp:' . \AmeliaStay\Infrastructure\WP\Frontend\BookingContent::ACCOMMODATION_BLOCK_NAME) . '%', '%' . $wpdb->esc_like('<!-- wp:' . \AmeliaStay\Infrastructure\WP\Frontend\BookingContent::DIVI_MODULE_NAME) . '%', '%' . $wpdb->esc_like('<!-- wp:' . \AmeliaStay\Infrastructure\WP\Frontend\BookingContent::ACCOMMODATION_DIVI_MODULE_NAME) . '%', '%' . $wpdb->esc_like('"widgetType":"' . \AmeliaStay\Infrastructure\WP\Frontend\BookingContent::ELEMENTOR_WIDGET_NAME . '"') . '%', '%' . $wpdb->esc_like('"widgetType":"' . \AmeliaStay\Infrastructure\WP\Frontend\BookingContent::ACCOMMODATION_ELEMENTOR_WIDGET_NAME . '"') . '%'));
        foreach ($ids as $id) {
            $page = \get_post((int) $id);
            if ($page instanceof \WP_Post && \AmeliaStay\Infrastructure\WP\Frontend\BookingContent::has_post_form($page)) {
                return $page->ID;
            }
        }
        return null;
    }
}
