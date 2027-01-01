<?php

/**
 * Shared pricing operation dependencies.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\RatePlan\Service\PricingMutationService;
use AmeliaStay\Domain\RatePlan\Port\PricingChangeRecorderInterface;
use AmeliaStay\Domain\RatePlan\Repository\PricingOperationRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\PricingSnapshotRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Infrastructure\Persistence\RatePlan\WpdbPricingOperationRepository;
use AmeliaStayVendor\League\Container\Container;
use AmeliaStay\Domain\Restriction\Repository\RestrictionRepositoryInterface;
use AmeliaStay\Application\RatePlan\Service\PricingEditorService;
use AmeliaStay\Application\RatePlan\Service\PricingProjectionWriter;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\RatePlan\Repository\NightlyRateRepositoryInterface;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\PricingEditorController;
/**
 * One shared mutation service groups nested cascades into the originating operation.
 */
final class PricingRestBindings
{
    /**
     * Register the operation boundary.
     *
     * @param Container $container Container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(PricingOperationRepositoryInterface::class, static function (): PricingOperationRepositoryInterface {
            global $wpdb;
            return new WpdbPricingOperationRepository($wpdb);
        });
        $container->addShared(PricingMutationService::class)->addArgument(TransactionManagerInterface::class)->addArgument(PricingOperationRepositoryInterface::class)->addArgument(PricingChangeRecorderInterface::class);
        $container->addShared(PricingProjectionWriter::class)->addArgument(NightlyRateRepositoryInterface::class)->addArgument(RestrictionRepositoryInterface::class);
        $container->addShared(PricingEditorService::class)->addArgument(PricingSnapshotRepositoryInterface::class)->addArgument(PricingMutationService::class)->addArgument(PricingProjectionWriter::class)->addArgument(ClockProviderInterface::class);
        $container->add(PricingEditorController::class)->addArgument(PricingEditorService::class);
    }
}
