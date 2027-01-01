<?php

/**
 * Payment gateways of core and of the registered modules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\DTO\PaymentGatewayDescriptor;
use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
/** Keeps registration order and all gateway-specific factories together. */
final class CorePaymentGateways
{
    /** League tag for gateway descriptors supplied by registered modules. */
    public const MODULE_DESCRIPTORS = 'ameliastay.payment.module-descriptors';
    /**
     * Register the gateways without constructing their services.
     *
     * @param ContainerInterface $container Current blog container.
     */
    public static function create(ContainerInterface $container): PaymentGatewayRegistry
    {
        $modules = $container->has(self::MODULE_DESCRIPTORS) ? $container->get(self::MODULE_DESCRIPTORS) : array();
        $modules[] = \AmeliaStay\Infrastructure\Payment\Square\SquarePaymentGateway::descriptor($container);
        usort($modules, static fn(PaymentGatewayDescriptor $left, PaymentGatewayDescriptor $right): int => $left->metadata->request_order <=> $right->metadata->request_order);
        return new PaymentGatewayRegistry($modules);
    }
}
