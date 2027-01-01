<?php

/**
 * WP-CLI STDIO server command (`wp ameliastay mcp serve`).
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Mcp\Cli;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityRegistrar;
use AmeliaStay\Infrastructure\WP\Mcp\AmeliaStayMcpServerRegistrar;
use Throwable;
use AmeliaStayVendor\WP\MCP\Cli\StdioServerBridge;
use WP_User;
/**
 * Serves `ameliastay-mcp-server` over STDIO for local desktop and IDE MCP clients.
 */
final class McpStdioCliCommand
{
    /**
     * Serve the Amelia Stay MCP server over STDIO.
     *
     * ## OPTIONS
     *
     * [--user=<id|login|email>]
     * : Authenticate the STDIO session as a specific WordPress user.
     *
     * ## EXAMPLES
     *
     *     wp ameliastay mcp serve --user=admin
     *
     * @when after_wp_load
     *
     * @param array<int, string>    $_args      Positional arguments (unused).
     * @param array<string, string> $assoc_args Associative CLI flags.
     */
    public function serve(array $_args, array $assoc_args): void
    {
        unset($_args);
        if (!\class_exists('WP_CLI')) {
            return;
        }
        if (isset($assoc_args['user']) && '' !== $assoc_args['user']) {
            $user = $this->resolve_user($assoc_args['user']);
            if (!$user instanceof WP_User) {
                \WP_CLI::error(\sprintf(
                    /* translators: %s: WP-CLI --user flag value. */
                    \__('WordPress user "%s" was not found.', 'amelia-stay'),
                    $assoc_args['user']
                ));
                return;
            }
            \wp_set_current_user($user->ID);
        }
        // Discard stray PHP notices/echoes on output buffers while StdioServerBridge writes directly to STDOUT fd.
        \ob_start(static fn(): string => '', 1);
        try {
            $registrar = ContainerFactory::get_container()->get(AbilityRegistrar::class);
            $server = AmeliaStayMcpServerRegistrar::boot_server($registrar, \false);
            if (null === $server) {
                \ob_end_clean();
                \WP_CLI::error(\__('Amelia Stay MCP requires WordPress 6.9 or newer.', 'amelia-stay'));
                return;
            }
            $bridge = new StdioServerBridge($server);
            $bridge->serve();
        } catch (Throwable $exception) {
            \ob_end_clean();
            \WP_CLI::error($exception->getMessage());
            return;
        }
        if (0 < \ob_get_level()) {
            \ob_end_clean();
        }
    }
    /**
     * Look up a WordPress user by numeric ID, login, or email address.
     *
     * @param string $identifier User ID, login, or email.
     */
    private function resolve_user(string $identifier): ?WP_User
    {
        if (\ctype_digit($identifier)) {
            $by_id = \get_user_by('id', (int) $identifier);
            return $by_id instanceof WP_User ? $by_id : null;
        }
        $by_login = \get_user_by('login', $identifier);
        if ($by_login instanceof WP_User) {
            return $by_login;
        }
        $by_email = \get_user_by('email', $identifier);
        return $by_email instanceof WP_User ? $by_email : null;
    }
}
