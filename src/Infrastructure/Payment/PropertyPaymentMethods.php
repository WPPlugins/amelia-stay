<?php

/**
 * Enabled checkout methods stored on a property.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Booking\Command\EnabledPaymentMethods;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
/** Flags and a connected account, complete credentials or bank details gate new checkouts only. */
final class PropertyPaymentMethods
{
    /**
     * Resolve the enabled methods, or null when the property does not exist.
     *
     * @param object                      $wpdb        Database connection.
     * @param int                         $property_id Property scope.
     * @param PaymentGatewayRegistry|null $gateways    Registered gateway contributions.
     */
    public static function for_property(object $wpdb, int $property_id, ?PaymentGatewayRegistry $gateways = null): ?EnabledPaymentMethods
    {
        $gateways ??= ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
        $row = \AmeliaStay\Infrastructure\Payment\PropertyGatewayRow::find($wpdb, $property_id, $gateways->property_columns());
        return null !== $row ? self::from_row($row, $gateways) : null;
    }
    /**
     * Resolve a property row using one definition of enabled.
     *
     * @param array<string,mixed>         $row      Property columns; without `settings` no method switched on there is offered.
     * @param PaymentGatewayRegistry|null $gateways Registered gateway contributions.
     */
    public static function from_row(array $row, ?PaymentGatewayRegistry $gateways = null): EnabledPaymentMethods
    {
        $gateways ??= ContainerFactory::get_container()->get(PaymentGatewayRegistry::class);
        $online = array();
        foreach ($gateways->all() as $descriptor) {
            $options = null === $descriptor->checkout->options ? null : ($descriptor->checkout->options)($row);
            if (null !== $options) {
                $online[$descriptor->id()] = $options;
            }
        }
        return new EnabledPaymentMethods($online, \AmeliaStay\Infrastructure\Payment\BankTransferPaymentMethod::from_row($row));
    }
}
