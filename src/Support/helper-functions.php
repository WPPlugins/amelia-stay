<?php

/**
 * Public helper functions.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStayVendor\Psr\Container\ContainerInterface;
if (!\defined('ABSPATH')) {
    exit;
}
if (!\function_exists('ameliastay') && !\function_exists('AmeliaStayVendor\ameliastay')) {
    /**
     * Return the Amelia Stay DI container. Kept for compatibility with older add-on versions.
     */
    function ameliastay(): ContainerInterface
    {
        return ContainerFactory::get_container();
    }
}
