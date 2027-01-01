<?php

/**
 * Contract for resolving a property's base currency.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Booking\Preview;

defined( 'ABSPATH' ) || exit;

use WP_REST_Response;
/**
 * Returns the base currency code for a property, or a REST error when the property is missing.
 */
interface PropertyCurrencyResolverInterface
{
    /**
     * Resolves the ISO currency code for the given property.
     *
     * @param int $property_id Property primary key.
     *
     * @return string|WP_REST_Response ISO currency code, or an error response when the property is not found.
     */
    public function resolve(int $property_id);
}
