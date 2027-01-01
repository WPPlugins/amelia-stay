<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\Argument\Literal;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\League\Container\Argument\LiteralArgument;
class CallableArgument extends LiteralArgument
{
    public function __construct(callable $value)
    {
        parent::__construct($value, LiteralArgument::TYPE_CALLABLE);
    }
}
