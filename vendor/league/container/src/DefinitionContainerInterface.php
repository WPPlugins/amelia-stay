<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\League\Container\Definition\DefinitionInterface;
use AmeliaStayVendor\League\Container\Inflector\InflectorInterface;
use AmeliaStayVendor\League\Container\ServiceProvider\ServiceProviderInterface;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
interface DefinitionContainerInterface extends ContainerInterface
{
    public function add(string $id, $concrete = null): DefinitionInterface;
    public function addServiceProvider(ServiceProviderInterface $provider): self;
    public function addShared(string $id, $concrete = null): DefinitionInterface;
    public function extend(string $id): DefinitionInterface;
    public function getNew($id);
    public function inflector(string $type, ?callable $callback = null): InflectorInterface;
}
