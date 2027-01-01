<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\Argument;

defined( 'ABSPATH' ) || exit;

class ResolvableArgument implements ResolvableArgumentInterface
{
    protected $value;
    public function __construct(string $value)
    {
        $this->value = $value;
    }
    public function getValue(): string
    {
        return $this->value;
    }
}
