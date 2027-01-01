<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\Exception;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Psr\Container\ContainerExceptionInterface;
use RuntimeException;
class ContainerException extends RuntimeException implements ContainerExceptionInterface
{
}
