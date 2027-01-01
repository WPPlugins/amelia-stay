<?php

/**
 * Feature service provider.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Feature\Service\FeatureService;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers the request-scoped feature service.
 */
final class FeatureServiceProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Services provided by this provider.
     *
     * @var array<int, string>
     */
    protected $provides = array(FeatureService::class);
    /**
     * Register feature services.
     *
     * @throws \RuntimeException When container is not League implementation.
     */
    public function register(): void
    {
        $container = $this->getContainer();
        if (!$container instanceof Container) {
            throw new \RuntimeException('Expected League container instance.');
        }
        $container->addShared(FeatureService::class, static function (): FeatureService {
            return new FeatureService(ContainerFactory::get_module_registry()->features(), PluginSettings::feature_settings_map());
        });
    }
}
