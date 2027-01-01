<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\Argument;

defined( 'ABSPATH' ) || exit;

interface ArgumentInterface
{
    /**
     * @return mixed
     */
    public function getValue();
}
