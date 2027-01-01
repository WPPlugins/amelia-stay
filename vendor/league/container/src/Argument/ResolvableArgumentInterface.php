<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\Argument;

defined( 'ABSPATH' ) || exit;

interface ResolvableArgumentInterface extends ArgumentInterface
{
    public function getValue(): string;
}
