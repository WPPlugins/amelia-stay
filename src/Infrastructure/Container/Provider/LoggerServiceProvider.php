<?php

/**
 * Logger service provider.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Logger\AmeliaStayLogger;
use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\Logger\LoggerFactory;
use AmeliaStay\Infrastructure\Logger\LogSanitizer;
use AmeliaStay\Infrastructure\Logger\RequestIdProvider;
use AmeliaStay\Infrastructure\Logger\Storage\WordPressUploadsLogPathResolver;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Registers logging services and aliases.
 */
final class LoggerServiceProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Services provided by this provider.
     *
     * @var array<int, string>
     */
    protected $provides = array(AmeliaStayLogger::class, ChannelLoggerInterface::class, LoggerFactory::class, LoggerInterface::class, LogSanitizer::class, RequestIdProvider::class, WordPressUploadsLogPathResolver::class);
    /**
     * Register logger services.
     */
    public function register(): void
    {
        $container = $this->resolve_container();
        $container->addShared(WordPressUploadsLogPathResolver::class);
        $container->addShared(LogSanitizer::class);
        $container->addShared(RequestIdProvider::class);
        $container->add(LoggerFactory::class)->addArgument(WordPressUploadsLogPathResolver::class)->addArgument(LogSanitizer::class)->addArgument(RequestIdProvider::class)->setShared(\true);
        $container->add(AmeliaStayLogger::class)->addArgument(LoggerFactory::class)->setShared(\true);
        $container->add(ChannelLoggerInterface::class, static function () use ($container): AmeliaStayLogger {
            return $container->get(AmeliaStayLogger::class);
        })->setShared(\true);
        $container->add(LoggerInterface::class, static function () use ($container): AmeliaStayLogger {
            return $container->get(AmeliaStayLogger::class);
        })->setShared(\true);
    }
    /**
     * Resolve League container implementation.
     *
     * @throws \RuntimeException When container is not League implementation.
     */
    private function resolve_container(): Container
    {
        $container = $this->getContainer();
        if (!$container instanceof Container) {
            throw new \RuntimeException('Expected League container instance.');
        }
        return $container;
    }
}
