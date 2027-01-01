<?php

/**
 * Core Square gateway registration and services.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Container\Binding\Rest\SquareConnectBindings;
use AmeliaStay\Infrastructure\Payment\Square\SquarePaymentGateway;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
/** Square remains usable with every optional gateway absent. */
final class SquarePaymentServiceProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Square-only service identifiers.
     *
     * @var list<string>
     */
    protected $provides = SquareConnectBindings::PROVIDES;
    /**
     * Register Square at the caller's current position in the registry.
     *
     * @param PaymentGatewayRegistry $registry Shared registry.
     * @param ContainerInterface     $container Current blog container.
     */
    public static function register_gateway(PaymentGatewayRegistry $registry, ContainerInterface $container): void
    {
        $registry->register(SquarePaymentGateway::descriptor($container));
    }
    /**
     * Register Square infrastructure without constructing services.
     *
     * @throws \RuntimeException When the container is not League.
     */
    public function register(): void
    {
        $container = $this->getContainer();
        if (!$container instanceof Container) {
            throw new \RuntimeException('Expected League container instance.');
        }
        SquareConnectBindings::register($container);
    }
}
