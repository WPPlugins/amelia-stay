<?php

/**
 * Encrypted gateway credentials stored on a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
/**
 * Builds the gateway credential map a payment adapter expects from a property row.
 */
final class PropertyGatewayCredentials
{
    /**
     * Credentials for one property, keyed by gateway.
     *
     * @param object                      $wpdb        WordPress database connection.
     * @param int                         $property_id Property id.
     *
     * @return array<string,string> Empty when the property does not exist.
     * @param PaymentGatewayRegistry|null $gateways Registered gateway contributions.
     */
    public static function for_property(object $wpdb, int $property_id, ?PaymentGatewayRegistry $gateways = null): array
    {
        $gateways ??= ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
        $row = \AmeliaStay\Infrastructure\Payment\PropertyGatewayRow::find($wpdb, $property_id, $gateways->property_columns());
        return null !== $row ? self::from_row($row, $gateways) : array();
    }
    /**
     * Credentials from a row holding the property's gateway columns.
     *
     * @param array<string,mixed>         $row Property row with `id` and its gateway columns.
     *
     * @return array<string,string>
     * @param PaymentGatewayRegistry|null $gateways Registered gateway contributions.
     */
    public static function from_row(array $row, ?PaymentGatewayRegistry $gateways = null): array
    {
        $gateways ??= ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
        $credentials = array();
        foreach ($gateways->all() as $descriptor) {
            $credentials[$descriptor->id()] = null === $descriptor->checkout->credentials ? '' : ($descriptor->checkout->credentials)($row);
        }
        return $credentials;
    }
    /**
     * The credentials that say a property can refund a payment of one gateway.
     *
     * The marker of a gateway with `refund_credentials_only` stands for no account of the property. So it counts for
     * a payment of that gateway only, and a property without any connected account is still "not configured" for a
     * payment of the other gateways.
     *
     * @param array<string,string>        $credentials Credentials from from_row().
     * @param string                      $gateway     Gateway of the payment to refund.
     *
     * @return array<string,string>
     * @param PaymentGatewayRegistry|null $gateways Registered gateway contributions.
     */
    public static function for_refund_of(array $credentials, string $gateway, ?PaymentGatewayRegistry $gateways = null): array
    {
        $gateways ??= ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
        foreach ($gateways->all() as $descriptor) {
            if ($descriptor->checkout->refund_credentials_only && $gateway !== $descriptor->id()) {
                unset($credentials[$descriptor->id()]);
            }
        }
        return $credentials;
    }
}
