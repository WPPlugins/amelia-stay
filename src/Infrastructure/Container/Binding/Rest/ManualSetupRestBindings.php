<?php

/**
 * Manual setup REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\Service\AiPlanApplyService;
use AmeliaStay\Application\AiSetup\Service\ManualSetupPlanBuilder;
use AmeliaStay\Infrastructure\WP\Rest\Ai\ManualSetupController;
use AmeliaStayVendor\League\Container\Container;
/**
 * Registers the "Set up manually" plan builder and endpoint (the apply service is the AI one).
 */
final class ManualSetupRestBindings
{
    /**
     * Register manual setup dependencies.
     *
     * @param Container $container League container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(ManualSetupPlanBuilder::class);
        $container->add(ManualSetupController::class)->addArgument(AiPlanApplyService::class)->addArgument(ManualSetupPlanBuilder::class);
    }
}
