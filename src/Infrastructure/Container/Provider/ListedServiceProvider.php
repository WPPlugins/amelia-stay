<?php

/**
 * Service provider that declares its services as a list.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Provider;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\League\Container\ServiceProvider\AbstractServiceProvider;
/**
 * League Container 4 asks each provider whether it provides a service; this answers from a list.
 *
 * A provider that only registers eagerly (a module provider core registers up front) keeps the
 * empty list.
 */
abstract class ListedServiceProvider extends AbstractServiceProvider
{
    /**
     * Services registered by this provider.
     *
     * @var array<int, string>
     */
    protected $provides = array();
    /**
     * Whether this provider registers the service.
     *
     * @param string $id Service id.
     */
    public function provides(string $id): bool
    {
        return \in_array($id, $this->provides, \true);
    }
}
