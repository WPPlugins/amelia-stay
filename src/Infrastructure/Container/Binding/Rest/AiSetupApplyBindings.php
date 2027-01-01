<?php

/**
 * AI setup apply executor container registration.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Finance\Service\BookingPolicyAdminService;
use AmeliaStay\Application\Property\Service\PropertyCreationService;
use AmeliaStay\Application\RatePlan\Service\RatePlanAdminService;
use AmeliaStay\Application\RatePlan\Service\RatePlanSetupService;
use AmeliaStay\Domain\Accommodation\Repository\AccommodationRepositoryInterface;
use AmeliaStay\Domain\AccommodationType\Repository\AccommodationTypeRepositoryInterface;
use AmeliaStay\Domain\AiSetup\Port\AiApplyExecutorInterface;
use AmeliaStay\Domain\Amenity\Repository\AmenityCategoryRepositoryInterface;
use AmeliaStay\Domain\Amenity\Repository\AmenityRepositoryInterface;
use AmeliaStay\Domain\Availability\Port\ClockProviderInterface;
use AmeliaStay\Domain\Finance\Repository\CancellationPolicyRepositoryInterface;
use AmeliaStay\Domain\Finance\Repository\ChargeRuleRepositoryInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\RatePlan\Repository\RatePlanRepositoryInterface;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\AccommodationsApplyHandler;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\AccommodationTypeApplyHandler;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyContext;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\AiApplyHandlerInterface;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\CancellationPolicyApplyHandler;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\ChargeRuleApplyHandler;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\CustomAmenityResolver;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\PropertyApplyHandler;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\RatePlanApplyHandler;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\RestrictionsApplyHandler;
use AmeliaStay\Infrastructure\WP\AiSetup\Apply\SettingsApplyHandler;
use AmeliaStay\Infrastructure\WP\AiSetup\WpAiApplyExecutor;
use AmeliaStay\Infrastructure\WP\Rest\Accommodation\AccommodationPayloadBuilder;
use AmeliaStay\Infrastructure\WP\Rest\AccommodationType\AccommodationTypePayloadBuilder;
use AmeliaStay\Infrastructure\WP\Rest\Property\PropertyPayloadBuilder;
use AmeliaStay\Application\Property\Port\PropertySettingsFieldsInterface;
use AmeliaStay\Infrastructure\WP\Rest\Restriction\PutRestrictionsAction;
use AmeliaStay\Infrastructure\WP\Rest\RatePlan\Support\RatePlanPayloadBuilder;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers the executor that applies AI setup (and manual setup) operations. Its dependencies
 * come from the other REST bindings, resolved lazily when the executor is first requested.
 */
final class AiSetupApplyBindings
{
    /**
     * Register the apply executor.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(AiApplyExecutorInterface::class, static function () use ($container): AiApplyExecutorInterface {
            $context = new AiApplyContext($container->get(ClockProviderInterface::class));
            return new WpAiApplyExecutor($container->get(PropertyRepositoryInterface::class), self::handlers($container, $context), $context);
        });
    }
    /**
     * One handler per apply-plan entity, sharing the run state.
     *
     * @param Container      $container League container.
     * @param AiApplyContext $context   Run state.
     *
     * @return array<string, AiApplyHandlerInterface>
     */
    private static function handlers(Container $container, AiApplyContext $context): array
    {
        $policies = $container->get(CancellationPolicyRepositoryInterface::class);
        $types = $container->get(AccommodationTypeRepositoryInterface::class);
        return array('property' => new PropertyApplyHandler(new PropertyPayloadBuilder($container->get(PropertySettingsFieldsInterface::class)), $container->get(PropertyCreationService::class), $container->get(PropertyRepositoryInterface::class), $policies, $context), 'cancellation_policy' => new CancellationPolicyApplyHandler($policies, $container->get(BookingPolicyAdminService::class), $context), 'accommodation_type' => new AccommodationTypeApplyHandler($container->get(AccommodationTypePayloadBuilder::class), $types, new CustomAmenityResolver($container->get(AmenityRepositoryInterface::class), $container->get(AmenityCategoryRepositoryInterface::class)), $context), 'accommodations' => new AccommodationsApplyHandler(new AccommodationPayloadBuilder(), $container->get(AccommodationRepositoryInterface::class), $types, $context), 'rate_plan' => new RatePlanApplyHandler($container->get(RatePlanSetupService::class), $container->get(RatePlanAdminService::class), $container->get(RatePlanRepositoryInterface::class), $context, $container->get(RatePlanPayloadBuilder::class)), 'restrictions' => new RestrictionsApplyHandler($container->get(PutRestrictionsAction::class), $context), 'charge_rule' => new ChargeRuleApplyHandler($container->get(ChargeRuleRepositoryInterface::class), $context), 'settings' => new SettingsApplyHandler());
    }
}
