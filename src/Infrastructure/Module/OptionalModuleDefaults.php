<?php

/**
 * Default contributions for optional modules.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Psr\Container\ContainerInterface;
/** Empty contributions for module extension points without registrations. */
trait OptionalModuleDefaults
{
    /** {@inheritDoc} */
    public function depends_on(): array
    {
        return array();
    }
    /**
     * {@inheritDoc}
     *
     * @param ContainerInterface $container Current blog container.
     */
    public function ability_definitions(ContainerInterface $container): array
    {
        unset($container);
        return array();
    }
    /** {@inheritDoc} */
    public function container_tasks(): array
    {
        return array();
    }
    /** {@inheritDoc} */
    public function admin_pages(): array
    {
        return array();
    }
    /** {@inheritDoc} */
    public function page_column_defaults(): array
    {
        return array();
    }
    /** {@inheritDoc} */
    public function privacy_policy_paragraphs(): array
    {
        return array();
    }
    /**
     * {@inheritDoc}
     *
     * @param ContainerInterface $container Current blog container.
     */
    public function boot(ContainerInterface $container): void
    {
        unset($container);
    }
}
