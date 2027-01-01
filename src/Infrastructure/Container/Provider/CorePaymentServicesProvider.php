<?php

/**
 * Gateway-neutral payment connection and settings services.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry;
use AmeliaStay\Infrastructure\Payment\Connect\GatewaySecretEncryptor;
use AmeliaStay\Infrastructure\Payment\Connect\GatewayConnectServices;
use AmeliaStay\Infrastructure\Payment\Connect\HandoffSignature;
use AmeliaStay\Infrastructure\Payment\Connect\HandoffStore;
use AmeliaStay\Infrastructure\Payment\Connect\MiddlewareClient;
use AmeliaStay\Infrastructure\Payment\Connect\MiddlewareSite;
use AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsRepository;
use AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsService;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Core owns shared services independently of every optional gateway.
 */
final class CorePaymentServicesProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Services available without resolving any gateway implementation.
     *
     * @var array<int, string>
     */
    protected $provides = array(GatewaySecretEncryptor::class, GatewayConnectServices::class, MiddlewareSite::class, MiddlewareClient::class, HandoffStore::class, HandoffSignature::class, GatewaySettingsRepository::class, GatewaySettingsService::class);
    /**
     * Register shared connection and settings infrastructure.
     *
     * @throws \RuntimeException When the container is not the League implementation.
     */
    public function register(): void
    {
        $container = $this->getContainer();
        if (!$container instanceof Container) {
            throw new \RuntimeException('Expected League container instance.');
        }
        $container->addShared(GatewaySecretEncryptor::class);
        $container->addShared(GatewayConnectServices::class, static fn(): GatewayConnectServices => new GatewayConnectServices($container->get(PaymentGatewayRegistry::class), $container));
        $container->addShared(MiddlewareSite::class, static fn(): MiddlewareSite => new MiddlewareSite(\defined('AMELIA_STAY_MIDDLEWARE_URL') ? (string) \AMELIA_STAY_MIDDLEWARE_URL : 'https://middleware.wpamelia.com/', $container->get(LoggerInterface::class)));
        $container->addShared(MiddlewareClient::class)->addArgument(MiddlewareSite::class);
        $container->addShared(HandoffStore::class);
        $container->addShared(
            HandoffSignature::class,
            // A local or staging middleware signs with its own key, like AMELIA_STAY_MIDDLEWARE_URL points at it.
            static fn(): HandoffSignature => \defined('AMELIA_STAY_MIDDLEWARE_PUBLIC_KEY') ? new HandoffSignature((string) \AMELIA_STAY_MIDDLEWARE_PUBLIC_KEY) : new HandoffSignature()
        );
        $container->addShared(GatewaySettingsRepository::class);
        $container->addShared(GatewaySettingsService::class, static fn(): GatewaySettingsService => new GatewaySettingsService($container->get(GatewaySettingsRepository::class), $container->get(PaymentGatewayRegistry::class), $container->get(LoggerInterface::class), $container));
    }
}
