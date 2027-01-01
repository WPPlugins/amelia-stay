<?php

/**
 * Which value a request parameter has when the address and the body both name it.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest;

defined( 'ABSPATH' ) || exit;

use WP_REST_Request;
/**
 * The address of a request says which record it is about. WordPress reads the JSON body first, so
 * `PATCH /charge-rules/5` with `"id": 6` in the body would change rule 6.
 */
final class RouteParameters
{
    /** Let the address win in every request to the plugin's own routes. */
    public static function register_hooks(): void
    {
        \add_filter('rest_request_parameter_order', array(self::class, 'address_first'), 10, 2);
    }
    /**
     * Parameter order of a request, with the parameters of the address first.
     *
     * @param string[]        $order   Sources in the order WordPress reads them.
     * @param WP_REST_Request $request Request.
     * @return string[]
     */
    public static function address_first($order, WP_REST_Request $request): array
    {
        $order = (array) $order;
        $namespace = '/' . (\defined('AMELIA_STAY_REST_NAMESPACE') ? \AMELIA_STAY_REST_NAMESPACE : 'ameliastay/v1') . '/';
        if (!\in_array('URL', $order, \true) || array() === $request->get_url_params() || strncmp('/' . \ltrim((string) $request->get_route(), '/'), $namespace, strlen($namespace)) !== 0) {
            return $order;
        }
        return \array_values(\array_unique(\array_merge(array('URL'), $order)));
    }
}
