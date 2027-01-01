<?php

/**
 * Anonymous usage tracking boot.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Options\OptInUsageCollector;
use AmeliaStay\Infrastructure\WP\Options\UsageConsentSource;
use AmeliaStay\Infrastructure\WP\Options\UsageTrackingSettings;
use AmeliaStayVendor\Melograno\UsageTracker\Core\UsageTracker;
/**
 * Starts the usage tracker with core's collector and watches who chooses consent. Tracking is
 * always opt-in: an active Amelia Stay Pro never turns it on.
 */
final class UsageTrackingBootstrap
{
    /**
     * Boot the tracker for this request.
     *
     * Consent an earlier Pro default turned on without the administrator's consent goes back off
     * before the tracker boots, so the tracker does not schedule a send for it, and the consent
     * notice asks again. The tracker's first boot stores "off" and arms the notice. The option
     * hooks are added last: the tracker's first-run writes and core's own are not an
     * administrator's choice. WordPress names the site's address in the User-Agent of every request,
     * so usage data is sent with the plugin's own ({@see self::without_site_address()}).
     *
     * @param string $plugin_file Main plugin file.
     */
    public static function boot(string $plugin_file): void
    {
        $collector = new OptInUsageCollector();
        (new UsageTrackingSettings($collector))->revoke_pro_consent();
        UsageTracker::init($collector, $plugin_file);
        (new UsageConsentSource($collector))->register_hooks();
        \add_filter('http_request_args', array(self::class, 'without_site_address'), 10, 2);
    }
    /**
     * Send usage data without the site's address, which it only holds as a one-way hash.
     *
     * @param mixed $args Arguments of a WordPress HTTP request.
     * @param mixed $url  Address the request goes to.
     * @return mixed
     */
    public static function without_site_address($args, $url)
    {
        if (\is_array($args) && \is_string($url) && self::is_usage_endpoint($url)) {
            $args['user-agent'] = 'AmeliaStay/' . \AMELIA_STAY_VERSION;
        }
        return $args;
    }
    /**
     * Whether the tracker sends usage data to this address.
     *
     * @param string $url Address of a request.
     */
    private static function is_usage_endpoint(string $url): bool
    {
        $service = \defined('MELOGRANO_BI_GATE_URL') ? (string) \constant('MELOGRANO_BI_GATE_URL') : 'https://bi.melograno.io';
        return strncmp($url, \rtrim($service, '/') . '/', strlen(\rtrim($service, '/') . '/')) === 0;
    }
}
