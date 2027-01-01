<?php

declare (strict_types=1);
namespace AmeliaStayVendor\League\Container\Exception;

defined( 'ABSPATH' ) || exit;

use AmeliaStayVendor\Psr\Container\NotFoundExceptionInterface;
use InvalidArgumentException;
class NotFoundException extends InvalidArgumentException implements NotFoundExceptionInterface
{
}
