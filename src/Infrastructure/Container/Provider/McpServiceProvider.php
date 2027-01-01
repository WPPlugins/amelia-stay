<?php

/**
 * Dependency injection service provider for WordPress Abilities and MCP.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Application\Mcp\Port\PropertyOverviewReaderInterface;
use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Application\Mcp\Service\PropertyOverviewService;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Infrastructure\Container\Binding\Mcp\AvailabilityMcpBindings;
use AmeliaStay\Infrastructure\Container\Binding\Mcp\BookingMcpBindings;
use AmeliaStay\Infrastructure\Container\Binding\Mcp\DiscoveryMcpBindings;
use AmeliaStay\Infrastructure\Container\Binding\Mcp\FinanceGuestMcpBindings;
use AmeliaStay\Infrastructure\Container\Binding\Mcp\PortfolioMcpBindings;
use AmeliaStay\Infrastructure\Persistence\Booking\BookingListReader;
use AmeliaStay\Infrastructure\Persistence\Calendar\CalendarTimelineQuery;
use AmeliaStay\Infrastructure\Persistence\Mcp\PropertyOverviewReader;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityRegistrar;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Wires `AbilityRegistrar` and MCP-supporting application services into League Container.
 */
final class McpServiceProvider extends \AmeliaStay\Infrastructure\Container\Provider\ListedServiceProvider
{
    /**
     * Services provided by this provider.
     *
     * @var array<int, string>
     */
    protected $provides = array(AbilityRegistrar::class, DefaultPropertyResolver::class, PropertyOverviewReaderInterface::class, PropertyOverviewService::class);
    /**
     * Register MCP services.
     *
     * @throws \RuntimeException When container is not a League Container instance.
     */
    public function register(): void
    {
        $container = $this->getContainer();
        if (!$container instanceof Container) {
            throw new \RuntimeException('Expected League container instance.');
        }
        $container->addShared(DefaultPropertyResolver::class, static fn(): DefaultPropertyResolver => new DefaultPropertyResolver($container->get(PropertyRepositoryInterface::class)));
        $container->addShared(PropertyOverviewReaderInterface::class, static fn(): PropertyOverviewReaderInterface => new PropertyOverviewReader($container->get(BookingListReader::class), $container->get(CalendarTimelineQuery::class), $container->get(ClockProviderInterface::class)));
        $container->addShared(PropertyOverviewService::class, static fn(): PropertyOverviewService => new PropertyOverviewService($container->get(AccommodationTypeRepositoryInterface::class), $container->get(AccommodationRepositoryInterface::class), $container->get(PropertyOverviewReaderInterface::class), $container->get(ClockProviderInterface::class)));
        $container->addShared(AbilityRegistrar::class, static function () use ($container): AbilityRegistrar {
            $logger = $container->has(LoggerInterface::class) ? $container->get(LoggerInterface::class) : null;
            $definitions = \array_merge(PortfolioMcpBindings::definitions($container, $logger), AvailabilityMcpBindings::definitions($container, $logger), BookingMcpBindings::definitions($container, $logger), FinanceGuestMcpBindings::definitions($container, $logger), DiscoveryMcpBindings::definitions($container, $logger));
            foreach (ContainerFactory::get_module_registry()->all() as $module) {
                $definitions = \array_merge($definitions, $module->ability_definitions($container));
            }
            return new AbilityRegistrar($definitions);
        });
    }
}
