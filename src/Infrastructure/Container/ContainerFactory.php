<?php

/**
 * Container factory.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\Container;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\Provider\BookingNotificationServiceProvider;
use AmeliaStay\Infrastructure\Container\Provider\CoreModulePortsServiceProvider;
use AmeliaStay\Infrastructure\Module\ActiveProPlugin;
use AmeliaStay\Infrastructure\Module\ProCompatibility;
use AmeliaStay\Infrastructure\Module\ProModuleProvenance;
use AmeliaStay\Infrastructure\Module\ProModuleRegistry;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
use AmeliaStay\Infrastructure\Container\Provider\EmailServiceProvider;
use AmeliaStay\Infrastructure\Container\Provider\FeatureServiceProvider;
use AmeliaStay\Infrastructure\Container\Provider\FrontendServiceProvider;
use AmeliaStay\Infrastructure\Container\Provider\LoggerServiceProvider;
use AmeliaStay\Infrastructure\Container\Provider\McpServiceProvider;
use AmeliaStay\Infrastructure\Container\Provider\PaymentServiceProvider;
use AmeliaStay\Infrastructure\Container\Provider\RestServiceProvider;
use AmeliaStay\Infrastructure\WP\Mcp\AmeliaStayMcpServerRegistrar;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\League\Container\ReflectionContainer;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
/**
 * Builds and caches the DI container.
 */
final class ContainerFactory
{
    /**
     * Container singleton.
     *
     * @var ContainerInterface|null
     */
    private static ?ContainerInterface $container = null;
    /**
     * Blog-scoped module collection.
     *
     * @var ProModuleRegistry|null
     */
    private static ?ProModuleRegistry $module_registry = null;
    /**
     * Blog-scoped compatibility result shared by PHP and asset consumers.
     *
     * @var ProCompatibility|null
     */
    private static ?ProCompatibility $pro_compatibility = null;
    /** Return the compatibility policy for the current blog. */
    public static function get_pro_compatibility(): ProCompatibility
    {
        if (null === self::$pro_compatibility) {
            self::$pro_compatibility = new ProCompatibility();
        }
        return self::$pro_compatibility;
    }
    /** Collect module definitions before any core service can resolve. */
    public static function get_module_registry(): ProModuleRegistry
    {
        if (null === self::$module_registry) {
            self::$module_registry = new ProModuleRegistry(new ProModuleProvenance(), self::get_pro_compatibility());
            \do_action('ameliastay_register_pro_modules', self::$module_registry);
        }
        return self::$module_registry;
    }
    /**
     * Get container singleton for request lifecycle.
     */
    public static function get_container(): ContainerInterface
    {
        if (self::$container instanceof ContainerInterface) {
            return self::$container;
        }
        $modules = self::get_module_registry();
        $container = new Container();
        foreach ($modules->all() as $module) {
            foreach ($module->service_providers() as $provider) {
                $container->addServiceProvider($provider);
                // League registers providers lazily; definitions must exist before any core provider.
                $provider->register();
            }
        }
        $container->delegate(new ReflectionContainer(\true));
        $container->addServiceProvider(new CoreModulePortsServiceProvider());
        $container->addServiceProvider(new FeatureServiceProvider());
        $container->addServiceProvider(new FrontendServiceProvider());
        $container->addServiceProvider(new BookingNotificationServiceProvider());
        $container->addServiceProvider(new EmailServiceProvider());
        $container->addServiceProvider(new LoggerServiceProvider());
        $container->addServiceProvider(new \AmeliaStay\Infrastructure\Container\Provider\CorePaymentServicesProvider());
        $container->addServiceProvider(new \AmeliaStay\Infrastructure\Container\Provider\SquarePaymentServiceProvider());
        $container->addServiceProvider(new PaymentServiceProvider());
        $container->addServiceProvider(new RestServiceProvider());
        $container->addServiceProvider(new McpServiceProvider());
        self::$container = $container;
        if ($modules->has_rejections()) {
            $modules->report_rejections($container->get(LoggerInterface::class));
        }
        return self::$container;
    }
    /**
     * Reset cached services after a blog switch or for test isolation.
     *
     * Repositories capture table prefixes when constructed; they cannot be reused
     * for another blog during network activation or uninstall.
     */
    public static function reset(): void
    {
        self::$container = null;
        self::$module_registry = null;
        self::$pro_compatibility = null;
        ActiveProPlugin::reset();
        AmeliaStayMcpServerRegistrar::reset();
    }
}
