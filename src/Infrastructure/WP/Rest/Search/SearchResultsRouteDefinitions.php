<?php

/**
 * REST route definition for the public search results.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Search;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use WP_REST_Server;
/**
 * Arguments of `GET /public/search/results`.
 */
final class SearchResultsRouteDefinitions
{
    /**
     * GET /results endpoint definition.
     *
     * @param callable $callback Controller callback.
     *
     * @return array<string, mixed>
     */
    public static function results_endpoint(callable $callback): array
    {
        return array('methods' => WP_REST_Server::READABLE, 'callback' => $callback, 'args' => array('property_id' => AbstractController::property_id_param_schema(\true), 'check_in' => array('description' => \__('Arrival date (Y-m-d).', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'check_out' => array('description' => \__('Departure date (Y-m-d); not a night of the stay.', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'validate_callback' => array(RequestValidation::class, 'date')), 'adults' => array('description' => \__('Adults.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 1, 'required' => \true, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'positive_int')), 'children' => array('description' => \__('Children.', 'amelia-stay'), 'type' => 'integer', 'minimum' => 0, 'default' => 0, 'required' => \false, 'sanitize_callback' => 'absint', 'validate_callback' => array(RequestValidation::class, 'optional_non_negative_int'))));
    }
}
