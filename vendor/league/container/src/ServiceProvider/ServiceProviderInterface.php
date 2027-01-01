<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\ServiceProvider;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\League\Container\ContainerAwareInterface;
interface ServiceProviderInterface extends ContainerAwareInterface
{
    public function getIdentifier(): string;
    public function provides(string $id): bool;
    public function register(): void;
    public function setIdentifier(string $id): ServiceProviderInterface;
}
