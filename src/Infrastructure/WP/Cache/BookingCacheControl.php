<?php

/**
 * Prevent caching live public booking responses.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Cache;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Cache policy at the WordPress boundary, including failures before dispatch.
 */
final class BookingCacheControl
{
    /**
     * Explicit no-store on every supported WordPress version, including anonymous guests.
     *
     * @var array<string,string>
     */
    private const HEADERS = array('Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private', 'Expires' => 'Wed, 11 Jan 1984 05:00:00 GMT', 'Pragma' => 'no-cache');
    /** Register before REST authentication or dispatch can fail. */
    public static function register_hooks(): void
    {
        \add_filter('rest_pre_dispatch', array(self::class, 'before_dispatch'), 0, 3);
        \add_filter('rest_post_dispatch', array(self::class, 'filter_response'), \PHP_INT_MAX, 3);
        \add_filter('rest_pre_serve_request', array(self::class, 'before_serve'), \PHP_INT_MAX, 4);
    }
    /**
     * Tell page-cache writers before a controller or REST-cache filter runs.
     *
     * @param mixed           $result  Precomputed result, preserved unchanged.
     * @param WP_REST_Server  $server  REST server.
     * @param WP_REST_Request $request Request.
     * @return mixed
     */
    public static function before_dispatch($result, WP_REST_Server $server, WP_REST_Request $request)
    {
        unset($server);
        if (self::is_live_route($request)) {
            self::prevent_storage();
        }
        return $result;
    }
    /**
     * Covers success, validation, permission, authentication and short-circuit responses.
     *
     * @param WP_REST_Response $response Final REST response.
     * @param WP_REST_Server   $server   REST server.
     * @param WP_REST_Request  $request  Request.
     */
    public static function filter_response(WP_REST_Response $response, WP_REST_Server $server, WP_REST_Request $request): WP_REST_Response
    {
        unset($server);
        if (self::is_live_route($request)) {
            self::prevent_storage();
            foreach (self::HEADERS as $name => $value) {
                $response->header($name, $value);
            }
        }
        return $response;
    }
    /**
     * Keep the outer HTTP response uncached with _envelope and older core no-cache headers.
     *
     * @param bool             $served   Whether another filter already served the request.
     * @param WP_REST_Response $response Response being served.
     * @param WP_REST_Request  $request  Request.
     * @param WP_REST_Server   $server   REST server.
     */
    public static function before_serve(bool $served, WP_REST_Response $response, WP_REST_Request $request, WP_REST_Server $server): bool
    {
        unset($response);
        if (self::is_live_route($request)) {
            self::prevent_storage();
            $server->send_headers(self::HEADERS);
        }
        return $served;
    }
    /** Prevent storing rendered forms, including forms inserted dynamically by a builder. */
    public static function prevent_page_cache(): void
    {
        self::prevent_storage();
        if (headers_sent()) {
            return;
        }
        foreach (self::HEADERS as $name => $value) {
            header($name . ': ' . $value);
        }
    }
    /** Flag the current request without changing an existing host constant. */
    private static function prevent_storage(): void
    {
        if (!\defined('DONOTCACHEPAGE')) {
            \define('DONOTCACHEPAGE', \true);
        }
    }
    /**
     * Routes are installation-relative, independent of wp-json or ?rest_route= transport.
     *
     * @param WP_REST_Request $request Request.
     */
    private static function is_live_route(WP_REST_Request $request): bool
    {
        $namespace = \defined('AMELIA_STAY_REST_NAMESPACE') ? \AMELIA_STAY_REST_NAMESPACE : 'ameliastay/v1';
        $prefix = '/' . $namespace . '/public/';
        foreach (array('availability', 'booking', 'search') as $group) {
            $base = $prefix . $group;
            if ($base === $request->get_route() || strncmp($request->get_route(), $base . '/', strlen($base . '/')) === 0) {
                return \true;
            }
        }
        return \false;
    }
}
