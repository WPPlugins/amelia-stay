<?php

/**
 * REST route shapes for public availability endpoints.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Availability;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use WP_REST_Server;
/**
 * Keeps {@see AvailabilityController::register_routes()} small for PHPMD limits.
 */
final class AvailabilityRouteDefinitions
{
    /**
     * GET /search endpoint definition.
     *
     * @param callable $callback Controller callback.
     *
     * @return array<string, mixed>
     */
    public static function search_endpoint(callable $callback): array
    {
        return array('methods' => WP_REST_Server::READABLE, 'callback' => $callback, 'args' => array('property_id' => AbstractController::property_id_param_schema(\true), 'accommodation_type_id' => array('required' => \true, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'), 'rate_plan_id' => array('required' => \false, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'), 'from' => array('required' => \true, 'type' => 'string', 'format' => 'date'), 'to' => array('required' => \true, 'type' => 'string', 'format' => 'date')));
    }
    /**
     * GET /check endpoint definition.
     *
     * @param callable $callback Controller callback.
     *
     * @return array<string, mixed>
     */
    public static function check_endpoint(callable $callback): array
    {
        return array('methods' => WP_REST_Server::READABLE, 'callback' => $callback, 'args' => array('property_id' => AbstractController::property_id_param_schema(\true), 'accommodation_type_id' => array('required' => \true, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'), 'rate_plan_id' => array('required' => \true, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'), 'check_in' => array('required' => \true, 'type' => 'string', 'format' => 'date'), 'check_out' => array('required' => \true, 'type' => 'string', 'format' => 'date'), 'adults' => array('required' => \true, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => 'absint'), 'children' => array('required' => \false, 'type' => 'integer', 'minimum' => 0, 'default' => 0, 'sanitize_callback' => 'absint')));
    }
    /**
     * GET /checkout-options endpoint definition.
     *
     * @param callable $callback Controller callback.
     *
     * @return array<string, mixed>
     */
    public static function checkout_options_endpoint(callable $callback): array
    {
        return array('methods' => WP_REST_Server::READABLE, 'callback' => $callback, 'args' => array('property_id' => AbstractController::property_id_param_schema(\true), 'accommodation_type_ids' => \AmeliaStay\Infrastructure\WP\Rest\Availability\AccommodationTypeListFilter::schema(), 'accommodation_type_id' => array('required' => \false, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => static function ($value) {
            if (null === $value || '' === $value) {
                return null;
            }
            return \absint($value);
        }, 'validate_callback' => array(RequestValidation::class, 'optional_positive_int')), 'rate_plan_id' => array('required' => \false, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => static function ($value) {
            if (null === $value || '' === $value) {
                return null;
            }
            return \absint($value);
        }, 'validate_callback' => array(RequestValidation::class, 'optional_positive_int')), 'check_in' => array('required' => \true, 'type' => 'string', 'format' => 'date'), 'max_nights' => array('required' => \false, 'type' => 'integer', 'minimum' => 1, 'maximum' => 90, 'default' => 30, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'positive_int'))));
    }
    /**
     * GET /calendar endpoint definition.
     *
     * The date format is checked by the use case: WordPress does not validate `format: date`.
     *
     * @param callable $callback Controller callback.
     *
     * @return array<string, mixed>
     */
    public static function calendar_endpoint(callable $callback): array
    {
        return array('methods' => WP_REST_Server::READABLE, 'callback' => $callback, 'args' => array('property_id' => AbstractController::property_id_param_schema(\true), 'accommodation_type_ids' => \AmeliaStay\Infrastructure\WP\Rest\Availability\AccommodationTypeListFilter::schema(), 'accommodation_type_id' => array('required' => \false, 'type' => 'integer', 'minimum' => 1, 'sanitize_callback' => static function ($value) {
            if (null === $value || '' === $value) {
                return null;
            }
            return \absint($value);
        }, 'validate_callback' => array(RequestValidation::class, 'optional_positive_int')), 'from' => array('required' => \true, 'type' => 'string', 'format' => 'date'), 'to' => array('required' => \true, 'type' => 'string', 'format' => 'date')));
    }
}
