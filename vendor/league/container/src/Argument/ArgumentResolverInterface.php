<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\Argument;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\League\Container\ContainerAwareInterface;
use ReflectionFunctionAbstract;
interface ArgumentResolverInterface extends ContainerAwareInterface
{
    public function resolveArguments(array $arguments): array;
    public function reflectArguments(ReflectionFunctionAbstract $method, array $args = []): array;
}
