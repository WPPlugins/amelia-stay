<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\Inflector;

defined( 'ABSPATH' ) || exit;

use IteratorAggregate;
use AmeliaStayVendor\League\Container\ContainerAwareInterface;
interface InflectorAggregateInterface extends ContainerAwareInterface, IteratorAggregate
{
    public function add(string $type, ?callable $callback = null): Inflector;
    public function inflect(object $object);
}
