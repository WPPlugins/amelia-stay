<?php

/**
 * Square DI bindings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Payment\Connect\HandoffSignature;
use AmeliaStay\Infrastructure\Payment\Connect\HandoffStore;
use AmeliaStay\Infrastructure\Payment\Connect\MiddlewareClient;
use AmeliaStay\Infrastructure\Payment\Connect\MiddlewareSite;
use AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsRepository;
use AmeliaStay\Infrastructure\Payment\Settings\SquareGatewaySettings;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareConnectService;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareLocations;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareMiddleware;
use AmeliaStay\Infrastructure\Payment\Square\Connect\SquareTokens;
use AmeliaStay\Infrastructure\Payment\Square\ApplePay\ApplePayDomains;
use AmeliaStay\Infrastructure\Payment\Square\ApplePay\DomainAssociationFile;
use AmeliaStay\Infrastructure\Payment\Square\SquareAdapter;
use AmeliaStay\Infrastructure\Payment\Square\SquareApi;
use AmeliaStay\Infrastructure\Payment\Square\SquareClient;
use AmeliaStay\Infrastructure\Payment\Connect\GatewaySecretEncryptor;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Registers the Square connection and the Square gateway.
 *
 * Uses the gateway-neutral middleware client and handoff services from core.
 */
final class SquareConnectBindings
{
    /**
     * Services registered here; listed by the payment service provider.
     *
     * @var list<class-string>
     */
    public const PROVIDES = array(SquareMiddleware::class, SquareApi::class, SquareTokens::class, SquareClient::class, SquareLocations::class, SquareGatewaySettings::class, SquareConnectService::class, SquareAdapter::class, DomainAssociationFile::class, ApplePayDomains::class);
    /**
     * Register the services.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(SquareMiddleware::class, static function () use ($container): SquareMiddleware {
            // Read through constant(): the value differs per build (config/middleware.php) and wp-config.php.
            $sandbox_url = \defined('AMELIA_STAY_MIDDLEWARE_SANDBOX_URL') ? (string) \constant('AMELIA_STAY_MIDDLEWARE_SANDBOX_URL') : '';
            return new SquareMiddleware(
                // Empty on production builds: only live sellers can be connected.
                '' === $sandbox_url ? null : new MiddlewareClient(new MiddlewareSite($sandbox_url, $container->get(LoggerInterface::class))),
                $container->get(MiddlewareClient::class)
            );
        });
        $container->addShared(SquareApi::class);
        $container->addShared(SquareTokens::class, static fn(): SquareTokens => new SquareTokens($container->get(SquareMiddleware::class), $container->get(GatewaySecretEncryptor::class), new GatewaySettingsRepository()));
        $container->addShared(SquareClient::class)->addArguments(array(SquareApi::class, SquareTokens::class));
        $container->addShared(SquareLocations::class)->addArgument(SquareClient::class);
        $container->addShared(SquareGatewaySettings::class)->addArguments(array(SquareLocations::class, SquareMiddleware::class, ApplePayDomains::class));
        $container->addShared(SquareConnectService::class, static fn(): SquareConnectService => new SquareConnectService($container->get(SquareMiddleware::class), $container->get(HandoffStore::class), $container->get(HandoffSignature::class), $container->get(SquareTokens::class), $container->get(SquareLocations::class), new GatewaySettingsRepository(), $container->get(SquareGatewaySettings::class), $container->get(LoggerInterface::class), $container->get(ApplePayDomains::class)));
        $container->addShared(SquareAdapter::class)->addArgument(SquareClient::class);
        $container->addShared(DomainAssociationFile::class);
        $container->addShared(ApplePayDomains::class)->addArguments(array(SquareClient::class, GatewaySettingsRepository::class, LoggerInterface::class));
    }
}
