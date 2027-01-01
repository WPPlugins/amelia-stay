<?php

/**
 * Finance REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Finance\Service\BookingPolicyAdminService;
use AmeliaStay\Application\Finance\Service\DefaultBookingPolicyBackfill;
use AmeliaStay\Application\Finance\Service\PropertyDefaultPolicyService;
use AmeliaStay\Domain\Finance\Port\CancellationPolicySnapshotSerializerInterface;
use AmeliaStay\Domain\Finance\Port\ChargeCalculationResultSerializerInterface;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Finance\Repository\ChargeRuleRepositoryInterface;
use AmeliaStay\Domain\Finance\Service\ChargeCalculator;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Shared\Port\TransactionManagerInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Infrastructure\Persistence\Finance\CancellationPolicySnapshotJsonSerializer;
use AmeliaStay\Infrastructure\Persistence\Finance\ChargeCalculationResultJsonSerializer;
use AmeliaStay\Infrastructure\Persistence\Finance\WpdbCancellationPolicyRepository;
use AmeliaStay\Infrastructure\Persistence\Finance\WpdbChargeRuleRepository;
use AmeliaStay\Infrastructure\WP\Rest\Finance\BookingPolicy\BookingPolicyController;
use AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule\ChargeRuleController;
use AmeliaStay\Infrastructure\WP\Rest\Finance\ChargeRule\ChargeRuleResponseMapper;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers finance repositories, serializers, services, and controllers.
 */
final class FinanceRestBindings
{
    /**
     * Register finance dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(CancellationPolicyRepositoryInterface::class, static function (): CancellationPolicyRepositoryInterface {
            global $wpdb;
            return new WpdbCancellationPolicyRepository($wpdb);
        });
        $container->addShared(PropertyDefaultPolicyService::class)->addArgument(CancellationPolicyRepositoryInterface::class)->addArgument(TransactionManagerInterface::class);
        $container->addShared(DefaultBookingPolicyBackfill::class)->addArgument(CancellationPolicyRepositoryInterface::class)->addArgument(PropertyDefaultPolicyService::class);
        $container->addShared(CancellationPolicySnapshotSerializerInterface::class, static fn(): CancellationPolicySnapshotSerializerInterface => new CancellationPolicySnapshotJsonSerializer());
        self::register_tax_services($container);
        $container->addShared(BookingPolicyAdminService::class)->addArgument(CancellationPolicyRepositoryInterface::class);
        $container->add(BookingPolicyController::class)->addArgument(CancellationPolicyRepositoryInterface::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(BookingPolicyAdminService::class);
    }
    /**
     * Register tax rule dependencies.
     *
     * @param Container $container League container.
     */
    private static function register_tax_services(Container $container): void
    {
        $container->addShared(ChargeRuleRepositoryInterface::class, static function (): ChargeRuleRepositoryInterface {
            global $wpdb;
            return new WpdbChargeRuleRepository($wpdb);
        });
        $container->addShared(ChargeCalculator::class, static fn(): ChargeCalculator => new ChargeCalculator());
        $container->addShared(ChargeCalculationResultSerializerInterface::class, static fn(): ChargeCalculationResultSerializerInterface => new ChargeCalculationResultJsonSerializer());
        $container->addShared(ChargeRuleResponseMapper::class)->addArgument(AccommodationTypeRepositoryInterface::class);
        $container->add(ChargeRuleController::class)->addArgument(ChargeRuleRepositoryInterface::class)->addArgument(PropertyRepositoryInterface::class)->addArgument(ChargeRuleResponseMapper::class)->addArgument(ChargeCalculator::class)->addArgument(ChargeCalculationResultSerializerInterface::class);
    }
}
