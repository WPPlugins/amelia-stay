<?php

/**
 * Payment section of the guest booking form.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Frontend;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Payment\BankTransferPaymentMethod;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStay\Infrastructure\WP\Translations\Guest\PaymentLabels;
/**
 * Seeds the `ameliastay/payment` Interactivity store and supplies the payment template data.
 */
final class PaymentSection
{
    /**
     * Interactivity store namespace of the payment section.
     *
     * @var string
     */
    public const STORE = 'ameliastay/payment';
    /**
     * Seed the payment store and return the data the template prints.
     *
     * @param list<array<string, mixed>> $methods Enabled payment methods from PublicPaymentConfig.
     * @param bool                       $seed    Whether to seed the store (the first form on a page).
     * @return array{methods: list<array<string, mixed>>, labels: array<string, string>, style: string}
     */
    public function prepare(array $methods, bool $seed = \true): array
    {
        $methods = self::ordered_methods($methods);
        $labels = PaymentLabels::all();
        if ($seed) {
            \wp_interactivity_state(self::STORE, $this->state($methods, $labels));
        }
        return array('methods' => $methods, 'labels' => $labels, 'style' => \AmeliaStay\Infrastructure\WP\Frontend\StyleTokens::inline_style());
    }
    /**
     * Initial state of the payment store.
     *
     * @param list<array<string, mixed>> $methods Enabled payment methods.
     * @param array<string, string>      $labels  Payment labels.
     * @return array<string, mixed>
     */
    public function state(array $methods, array $labels): array
    {
        $methods = self::ordered_methods($methods);
        $first = $methods[0]['method'] ?? null;
        $state = array(
            'restUrl' => \rest_url(\AMELIA_STAY_REST_NAMESPACE . '/'),
            'locale' => (string) \get_locale(),
            'methods' => $methods,
            'selectedMethod' => \is_string($first) ? $first : null,
            // What the method cards bind (`checked`, `is-selected`); the script keeps it in step.
            'selected' => \is_string($first) ? array($first => \true) : array(),
            'fontCssUrl' => self::font_css_url(),
            'status' => 'idle',
            'error' => '',
            'labels' => $labels,
            'priceFormat' => self::price_format(),
        );
        // A registered gateway can finish a booking it started, also while it is switched off.
        foreach (self::gateways()->ids() as $gateway_id) {
            $state[$gateway_id . 'Available'] = \true;
        }
        return $state;
    }
    /** Gateways registered on this request. */
    private static function gateways(): PaymentGatewayRegistry
    {
        return ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
    }
    /**
     * Keep the preferred initial method in the same order as the rendered cards.
     *
     * @param list<array<string, mixed>> $methods Configured methods.
     * @return list<array<string, mixed>>
     */
    public static function ordered_methods(array $methods): array
    {
        $order = array('bank_transfer' => BankTransferPaymentMethod::CARD_ORDER);
        foreach (self::gateways()->all() as $descriptor) {
            $order[$descriptor->id()] = $descriptor->metadata->card_order;
        }
        \usort($methods, static fn(array $left, array $right): int => ($order[$left['method'] ?? ''] ?? 99) <=> ($order[$right['method'] ?? ''] ?? 99));
        return $methods;
    }
    /**
     * Icon in the sprite of a method's payment card; null for a gateway shown without one.
     *
     * @param string $method Method name.
     */
    public static function card_icon(string $method): ?string
    {
        if ('bank_transfer' === $method) {
            return '#amst-i-landmark';
        }
        return self::gateways()->get($method)->metadata->card_icon ?? \true ? '#amst-i-credit-card' : null;
    }
    /**
     * Stylesheet with the theme's web fonts for the gateways' card fields (they render in
     * iframes and cannot see the page's fonts); HTTPS only, empty when the site sets none.
     */
    private static function font_css_url(): string
    {
        $url = \apply_filters('ameliastay_booking_font_css_url', '');
        $url = \is_string($url) ? \esc_url_raw($url, array('https')) : '';
        return $url;
    }
    /**
     * Price format settings, in the shape `formatPrice()` from `@ameliastay/shared` reads.
     *
     * @return array{decimalSeparator: string, decimalPlaces: int, thousandSeparator: string, symbolPosition: string}
     */
    public static function price_format(): array
    {
        $settings = PluginSettings::load();
        return array('decimalSeparator' => $settings->decimal_separator, 'decimalPlaces' => $settings->decimal_places, 'thousandSeparator' => $settings->thousand_separator, 'symbolPosition' => $settings->symbol_position);
    }
}
