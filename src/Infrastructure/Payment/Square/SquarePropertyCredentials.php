<?php

/**
 * Square credentials of one property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Square;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Domain\Exception\PaymentException;
use AmeliaStay\Infrastructure\Payment\PropertyGatewayRow;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnection;
/**
 * Loads the Square connection payload of a property for the return handler and the cleanup task.
 */
final class SquarePropertyCredentials
{
    /**
     * Credentials payload of the property.
     *
     * @param int $property_id Property ID.
     *
     * @throws PaymentException When no seller is connected.
     */
    public static function load(int $property_id): string
    {
        global $wpdb;
        $credentials = SquareConnection::credentials_from_row(PropertyGatewayRow::active($wpdb, $property_id, \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentConfiguration::PROPERTY_COLUMNS) ?? array());
        if ('' === $credentials) {
            throw new PaymentException(\esc_html__('Square is not connected for this property.', 'amelia-stay'), 'ameliastay_square_no_config', 422);
        }
        return $credentials;
    }
}
