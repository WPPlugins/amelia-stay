<?php

/**
 * `[ameliastay_booking]` shortcode.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Payment\PublicPaymentConfig;
/**
 * Guest booking form shell.
 *
 * Renders the sections of the form (for now only the payment section and the confirm button)
 * as server-side HTML with Interactivity API directives; the booking script module takes over
 * in the browser.
 */
final class BookingShortcode
{
    /**
     * @var PublicPaymentConfig
     */
    private PublicPaymentConfig $payment_config;
    /**
     * @var PaymentSection
     */
    private \AmeliaStay\Infrastructure\WP\Frontend\PaymentSection $payment_section;
    /**
     * @var FrontendAssets
     */
    private \AmeliaStay\Infrastructure\WP\Frontend\FrontendAssets $assets;
    /**
     * @var ViewRenderer
     */
    private \AmeliaStay\Infrastructure\WP\Frontend\ViewRenderer $views;
    /**
     * @var BookingFormTargetResolver
     */
    private \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTargetResolver $targets;
    /**
     * @var BookingFormNotices
     */
    private \AmeliaStay\Infrastructure\WP\Frontend\BookingFormNotices $notices;
    /**
     * @var BookingFormState
     */
    private \AmeliaStay\Infrastructure\WP\Frontend\BookingFormState $form_state;
    /**
     * Shortcode tag.
     *
     * @var string
     */
    public const TAG = 'ameliastay_booking';
    /** Accommodation page entry point. */
    public const ACCOMMODATION_TAG = 'ameliastay_accommodation';
    /**
     * Interactivity store namespace owned by the booking form.
     *
     * @var string
     */
    public const CHECKOUT_STORE = 'ameliastay/checkout';
    /**
     * Whether a form already seeded the stores in this request.
     *
     * @var bool
     */
    private bool $seeded = \false;
    /**
     * Constructor.
     *
     * @param PublicPaymentConfig       $payment_config  Currency and payment methods of a property.
     * @param PaymentSection            $payment_section Payment section.
     * @param FrontendAssets            $assets          Booking assets.
     * @param ViewRenderer              $views           Template renderer.
     * @param BookingFormTargetResolver $targets Target resolver.
     * @param BookingFormNotices        $notices Guest and editor copy.
     * @param BookingFormState          $form_state Checkout state builder.
     */
    public function __construct(PublicPaymentConfig $payment_config, \AmeliaStay\Infrastructure\WP\Frontend\PaymentSection $payment_section, \AmeliaStay\Infrastructure\WP\Frontend\FrontendAssets $assets, \AmeliaStay\Infrastructure\WP\Frontend\ViewRenderer $views, \AmeliaStay\Infrastructure\WP\Frontend\BookingFormTargetResolver $targets, \AmeliaStay\Infrastructure\WP\Frontend\BookingFormNotices $notices, \AmeliaStay\Infrastructure\WP\Frontend\BookingFormState $form_state)
    {
        $this->payment_config = $payment_config;
        $this->payment_section = $payment_section;
        $this->assets = $assets;
        $this->views = $views;
        $this->targets = $targets;
        $this->notices = $notices;
        $this->form_state = $form_state;
    }
    /**
     * Shortcode callback.
     *
     * @param array<string, mixed>|string $attributes Shortcode attributes ('' when none are given).
     * @param string                      $tag Booking entry point.
     * @return string HTML.
     */
    public function render($attributes, string $tag = self::TAG): string
    {
        \AmeliaStay\Infrastructure\WP\Cache\BookingCacheControl::prevent_page_cache();
        $target = $this->targets->resolve(\AmeliaStay\Infrastructure\WP\Frontend\BookingContext::from_attributes($attributes, $tag));
        $config = $target->is_ready() ? $this->payment_config->for_property($target->property_id()) : null;
        $resolved = $target;
        $state = null !== $config ? $this->form_state->build($target, $config['currency'], $resolved) : null;
        $target = $resolved;
        if ($target->is_ready() && null === $config) {
            $target = $target->without_catalog(\false);
        }
        if (null === $config || null === $state) {
            $this->assets->enqueue_styles();
            return $this->views->render('booking-unavailable', array('guest_notice' => $this->notices->guest($target), 'editor_notice' => $this->notices->editor($target)));
        }
        // The stores hold one booking, so the first form on a page owns their state; the script
        // takes any later form out. Rendering twice (a plugin that pre-renders content) is harmless.
        $view = $this->payment_section->prepare($config['methods'], !$this->seeded);
        if (!$this->seeded) {
            // Keep the checkout payload unchanged for disabled collection and older bundles.
            if ('off' === $state['idDocumentMode']) {
                unset($state['idDocumentMode'], $state['idDocument']);
            }
            \wp_interactivity_state(self::CHECKOUT_STORE, $state);
            $this->seeded = \true;
        }
        $view['form'] = $state;
        $view['editor_notice'] = $this->notices->editor($target);
        $view['duplicate_notice'] = $this->notices->duplicate();
        $this->assets->enqueue_booking();
        return \wp_interactivity_process_directives($this->views->render('booking-form', $view));
    }
}
