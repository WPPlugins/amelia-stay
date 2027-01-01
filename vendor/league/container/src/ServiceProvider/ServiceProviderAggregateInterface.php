<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\ServiceProvider;

defined( 'ABSPATH' ) || exit;

use IteratorAggregate;
use AmeliaStayVendor\League\Container\ContainerAwareInterface;
interface ServiceProviderAggregateInterface extends ContainerAwareInterface, IteratorAggregate
{
    public function add(ServiceProviderInterface $provider): ServiceProviderAggregateInterface;
    public function provides(string $id): bool;
    public function register(string $service): void;
}
