<?php

/**
 * Personal calendar preference REST controller.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\RatePlan;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use AmeliaStay\Infrastructure\WP\UserOptions\RateCalendarPreferences;
use AmeliaStay\Infrastructure\WP\UserOptions\RateCalendarPreferencesNormalizer;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Loads and saves the authenticated user's personal calendar preferences.
 */
final class RateCalendarPreferencesController extends AbstractController
{
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'rate-calendar';
    /**
     * Register GET and PUT /admin/rate-calendar/preferences.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_routes('preferences', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_preferences')), array('methods' => 'PUT', 'callback' => $routes->callback('update_preferences'), 'args' => array('preferences' => array('type' => 'object', 'required' => \true)))), Capabilities::MANAGE_RATES);
    }
    /**
     * Return preferences for the authenticated user.
     */
    public function get_preferences(): WP_REST_Response
    {
        return $this->success(array('preferences' => RateCalendarPreferences::load(\get_current_user_id())));
    }
    /**
     * Save a complete preference resource for the authenticated user.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function update_preferences(WP_REST_Request $request): WP_REST_Response
    {
        $params = $request->get_json_params();
        $preferences = \is_array($params) ? $params['preferences'] ?? null : null;
        if (!\is_array($preferences) || !RateCalendarPreferencesNormalizer::is_valid_complete_payload($preferences)) {
            return $this->error('ameliastay_rate_calendar_preferences_invalid', \__('A complete set of valid calendar preferences is required.', 'amelia-stay'), 400);
        }
        $user_id = \get_current_user_id();
        if (!RateCalendarPreferences::save($user_id, $preferences)) {
            return $this->error('ameliastay_rate_calendar_preferences_save_failed', \__('The calendar preferences could not be saved.', 'amelia-stay'), 500);
        }
        return $this->success(array('preferences' => RateCalendarPreferences::load($user_id)));
    }
}
