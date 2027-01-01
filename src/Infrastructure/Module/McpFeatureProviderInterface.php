<?php

/**
 * Optional module contract: what the module adds to the portfolio snapshot for assistants.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Psr\Container\ContainerInterface;
/** Without a module that implements it the snapshot names no optional feature. */
interface McpFeatureProviderInterface
{
    /**
     * Whether each feature of the module is switched on, by name.
     *
     * @param ContainerInterface $container Current blog container.
     * @return array<string, bool>
     */
    public function mcp_features(ContainerInterface $container): array;
}
