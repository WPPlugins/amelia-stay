<?php

/**
 * Demo data endpoints.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Setup;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Setup\Service\DemoDataService;
use AmeliaStay\Domain\Exception\DomainException;
use AmeliaStay\Domain\Shared\ValueObject\CurrencyCode;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Asset\TimeZoneCountries;
use AmeliaStay\Infrastructure\WP\Rest\Ai\AbstractAiController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * /admin/setup/demo — "Explore with demo data" on the welcome page.
 *
 * - `GET`: `{ active, property_id }`.
 * - `POST`: installs the demo (409 `ALREADY_SET_UP` when the site has a property); data is the
 *   setup receipt plus `bookings`, the number of demo bookings created.
 * - `DELETE`: removes it (404 when none is installed); data is `{ removed: true }`.
 */
final class DemoDataController extends AbstractAiController
{
    /**
     * @var DemoDataService
     * @readonly
     */
    private DemoDataService $demo;
    /** REST resource base: /admin/setup/… */
    protected const REST_BASE = 'setup';
    /** Logger channel. */
    protected const LOG_CHANNEL = 'rest:setup';
    private const FALLBACK_TIMEZONE = 'UTC';
    private const FALLBACK_COUNTRY = 'US';
    /**
     * Constructor.
     *
     * @param DemoDataService $demo Demo data.
     */
    public function __construct(DemoDataService $demo)
    {
        $this->demo = $demo;
        parent::__construct();
    }
    /**
     * Register routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_routes('demo', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('status')), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('install')), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('remove'))), Capabilities::MANAGE_SETTINGS);
    }
    /**
     * GET /admin/setup/demo.
     *
     * @param WP_REST_Request $request Request.
     */
    public function status(WP_REST_Request $request): WP_REST_Response
    {
        unset($request);
        return $this->execute_with_error_handling(fn(): array => $this->demo->status(), self::LOG_CHANNEL);
    }
    /**
     * POST /admin/setup/demo.
     *
     * @param WP_REST_Request $request Request.
     */
    public function install(WP_REST_Request $request): WP_REST_Response
    {
        unset($request);
        return $this->execute_with_error_handling(function (): WP_REST_Response {
            $timezone = self::site_timezone();
            $country = self::site_country($timezone);
            return $this->platform_response($this->demo->install($timezone, self::site_currency($country), $country, \get_current_user_id()));
        }, self::LOG_CHANNEL);
    }
    /**
     * DELETE /admin/setup/demo.
     *
     * @param WP_REST_Request $request Request.
     */
    public function remove(WP_REST_Request $request): WP_REST_Response
    {
        unset($request);
        return $this->execute_with_error_handling(function (): array {
            $this->demo->remove();
            return array('removed' => \true);
        }, self::LOG_CHANNEL);
    }
    /**
     * The site's time zone, as a named zone (an offset-only site reads as UTC).
     */
    private static function site_timezone(): string
    {
        $zone = \wp_timezone_string();
        return \in_array($zone, \DateTimeZone::listIdentifiers(), \true) ? $zone : self::FALLBACK_TIMEZONE;
    }
    /**
     * The country the site's time zone lies in.
     *
     * @param string $timezone Time zone.
     */
    private static function site_country(string $timezone): string
    {
        return TimeZoneCountries::map()[$timezone] ?? self::FALLBACK_COUNTRY;
    }
    /**
     * That country's currency when the plugin supports it, else the plugin's default.
     *
     * @param string $country Country code.
     */
    private static function site_currency(string $country): string
    {
        $currency = (string) (TimeZoneCountries::currencies(array($country))[$country] ?? '');
        try {
            return (new CurrencyCode($currency))->value();
        } catch (DomainException $exception) {
            unset($exception);
            return CurrencyCode::DEFAULT_CURRENCY;
        }
    }
}
