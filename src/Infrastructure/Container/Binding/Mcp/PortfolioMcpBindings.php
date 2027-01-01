<?php

/**
 * Portfolio & room-operations MCP ability bindings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Mcp;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Accommodation\Service\AccommodationServicePeriodService;
use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Application\Mcp\Service\PropertyOverviewService;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Abilities\Contract\AbilityDefinitionInterface;
use AmeliaStay\Infrastructure\WP\Abilities\Portfolio\CreateServicePeriodAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Portfolio\GetPropertyCatalogAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Portfolio\GetPropertyOverviewAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Portfolio\ListPropertiesAbility;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Instantiates the 5 Portfolio & Room Operations abilities.
 */
final class PortfolioMcpBindings
{
    /**
     * Build portfolio ability definitions.
     *
     * @param Container            $container League container.
     * @param LoggerInterface|null $logger    Optional logger.
     *
     * @return array<int, AbilityDefinitionInterface>
     */
    public static function definitions(Container $container, ?LoggerInterface $logger): array
    {
        $resolver = $container->get(DefaultPropertyResolver::class);
        return array(new GetPropertyOverviewAbility($resolver, $container->get(PropertyOverviewService::class), $logger), new ListPropertiesAbility($container->get(PropertyRepositoryInterface::class), $logger), new GetPropertyCatalogAbility($resolver, $container->get(AccommodationTypeRepositoryInterface::class), $container->get(AccommodationRepositoryInterface::class), $container->get(RatePlanRepositoryInterface::class), $container->get(CancellationPolicyRepositoryInterface::class), $logger), new CreateServicePeriodAbility($resolver, $container->get(AccommodationServicePeriodService::class), $logger));
    }
}
