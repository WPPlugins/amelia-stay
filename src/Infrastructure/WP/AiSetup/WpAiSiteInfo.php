<?php

/**
 * Site facts for the AI setup.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\AiSetup;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\AiSetupProduct;
use AmeliaStay\Domain\AiSetup\Port\AiSiteInfoInterface;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
/**
 * Product facts on top of the WordPress environment facts of {@see WpAiSiteEnvironment}.
 */
final class WpAiSiteInfo extends \AmeliaStay\Infrastructure\WP\AiSetup\WpAiSiteEnvironment implements AiSiteInfoInterface
{
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /**
     * Constructor.
     *
     * @param PropertyRepositoryInterface $properties Property repository.
     */
    public function __construct(PropertyRepositoryInterface $properties)
    {
        $this->properties = $properties;
    }
    /**
     * {@inheritDoc}
     */
    public function platform_plan(): string
    {
        /**
         * Filter the identifier of the installed plugins this site reports to the AI setup service.
         *
         * @since 1.3.1
         *
         * @param string $plan Identifier known to the service.
         */
        $plan = \apply_filters('ameliastay_ai_setup_plan', AiSetupProduct::DEFAULT_PLAN);
        return \is_string($plan) && '' !== $plan ? $plan : AiSetupProduct::DEFAULT_PLAN;
    }
    /**
     * {@inheritDoc}
     */
    public function product_version(): string
    {
        return \defined('AMELIA_STAY_VERSION') ? (string) \constant('AMELIA_STAY_VERSION') : '0';
    }
    /**
     * {@inheritDoc}
     *
     * The currency is a property setting and no property exists before the setup, so there is no
     * site-level currency to report.
     */
    public function configured_currency(): ?string
    {
        return null;
    }
    /**
     * {@inheritDoc}
     */
    public function current_user_id(): int
    {
        return (int) \get_current_user_id();
    }
    /**
     * {@inheritDoc}
     */
    public function has_property(): bool
    {
        return $this->properties->count() > 0;
    }
}
