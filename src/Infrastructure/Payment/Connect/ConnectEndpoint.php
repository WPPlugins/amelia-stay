<?php

/**
 * Where the Amelia middleware delivers connected accounts.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Payment\Connect;

defined( 'ABSPATH' ) || exit;

/**
 * Product name and admin-ajax endpoint shared by every provider this plugin connects.
 */
final class ConnectEndpoint
{
    /**
     * Product name at the middleware; selects this plugin's action and calls.
     */
    public const PRODUCT = 'amelia-stay';
    /**
     * The admin-ajax action the middleware delivers to.
     */
    public const AJAX_ACTION = 'ameliastay_oauth';
    /**
     * The admin-ajax URL the middleware delivers to and the signature covers.
     *
     * The scheme follows the site URL rather than the current request, so the URL sent
     * at the start matches the one checked at the end.
     */
    public static function admin_ajax_url(): string
    {
        return \admin_url('admin-ajax.php', self::uses_https() ? 'https' : 'http');
    }
    /**
     * Whether connected accounts are delivered over an encrypted connection.
     */
    public static function uses_https(): bool
    {
        return \is_ssl() || strncmp((string) \get_option('siteurl'), 'https://', strlen('https://')) === 0;
    }
}
