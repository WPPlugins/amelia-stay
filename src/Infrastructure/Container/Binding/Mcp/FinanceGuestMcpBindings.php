<?php

/**
 * Guest and Finance MCP ability bindings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Mcp;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Mcp\Service\DefaultPropertyResolver;
use AmeliaStay\Domain\Guest\Repository\GuestRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\Payment\TransactionReader;
use AmeliaStay\Infrastructure\WP\Abilities\Contract\AbilityDefinitionInterface;
use AmeliaStay\Infrastructure\WP\Abilities\Finance\GetTransactionsSummaryAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Guest\CreateGuestAbility;
use AmeliaStay\Infrastructure\WP\Abilities\Guest\ListGuestsAbility;
use AmeliaStay\Infrastructure\WP\Rest\Guest\Support\GuestPayloadBuilder;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStayVendor\Psr\Log\LoggerInterface;
/**
 * Instantiates the 2 Guest CRM abilities and the transactions summary ability.
 */
final class FinanceGuestMcpBindings
{
    /**
     * Build guest and finance ability definitions.
     *
     * @param Container            $container League container.
     * @param LoggerInterface|null $logger    Optional logger.
     *
     * @return array<int, AbilityDefinitionInterface>
     */
    public static function definitions(Container $container, ?LoggerInterface $logger): array
    {
        $resolver = $container->get(DefaultPropertyResolver::class);
        $guests = $container->get(GuestRepositoryInterface::class);
        return array(new ListGuestsAbility($guests, $logger), new CreateGuestAbility($guests, new GuestPayloadBuilder(), $logger), new GetTransactionsSummaryAbility($resolver, $container->get(TransactionReader::class), $logger));
    }
}
