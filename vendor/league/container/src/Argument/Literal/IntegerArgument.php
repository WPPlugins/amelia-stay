<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\Argument\Literal;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\League\Container\Argument\LiteralArgument;
class IntegerArgument extends LiteralArgument
{
    public function __construct(int $value)
    {
        parent::__construct($value, LiteralArgument::TYPE_INT);
    }
}
