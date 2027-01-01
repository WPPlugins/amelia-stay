<?php

/**
 * Transport-level authentication and capability gate for the Amelia Stay MCP server.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Mcp;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Options\McpPluginSettings;
/**
 * Ensures only authenticated WordPress users who hold at least one Amelia Stay capability
 * may establish sessions or list components on `ameliastay-mcp-server`.
 *
 * Relies on WordPress Core authentication (Cookie + `X-WP-Nonce`, Application Passwords,
 * and WordPress/Jetpack OAuth 2.1 tokens) without custom Basic-Auth password parsing.
 */
final class McpTransportPermissionGate
{
    /**
     * Determine whether the current WordPress user may access the MCP transport.
     *
     * @param mixed $_request Optional `WP_REST_Request` passed by `HttpTransport`.
     */
    public static function can_access_transport($_request = null): bool
    {
        unset($_request);
        if (!\is_user_logged_in()) {
            return \false;
        }
        if (!McpPluginSettings::is_enabled()) {
            return \false;
        }
        foreach (Capabilities::get_all() as $capability) {
            if (\current_user_can($capability)) {
                return \true;
            }
        }
        return \false;
    }
}
