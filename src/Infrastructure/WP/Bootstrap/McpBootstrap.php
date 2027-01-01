<?php

/**
 * WordPress bootstrap for Amelia Stay Abilities API and MCP server.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityCategoryRegistrar;
use AmeliaStay\Infrastructure\WP\Abilities\AbilityRegistrar;
use AmeliaStay\Infrastructure\WP\Mcp\AmeliaStayMcpServerRegistrar;
use AmeliaStay\Infrastructure\WP\Mcp\Cli\McpStdioCliCommand;
use AmeliaStay\Infrastructure\WP\Options\McpPluginSettings;
/**
 * Registers WordPress 6.9+ abilities and the `ameliastay-mcp-server` transport.
 *
 * Degrades silently on WordPress 6.5–6.8 where `WP_Ability` is absent.
 */
final class McpBootstrap
{
    /**
     * Register WordPress lifecycle hooks when Abilities API is available and MCP is enabled.
     */
    public static function register_hooks(): void
    {
        if (!self::is_abilities_api_available()) {
            return;
        }
        if (!McpPluginSettings::is_enabled()) {
            return;
        }
        \add_action('wp_abilities_api_categories_init', array(AbilityCategoryRegistrar::class, 'register_categories'));
        \add_action('wp_abilities_api_init', array(self::class, 'register_abilities'));
        \add_action('rest_api_init', array(self::class, 'register_http_server'), 15);
        self::register_cli_command();
    }
    /**
     * Whether WordPress 6.9+ Abilities API is present in the runtime.
     */
    public static function is_abilities_api_available(): bool
    {
        return \class_exists('WP_Ability') && \function_exists('wp_register_ability');
    }
    /**
     * Hook callback: register all Amelia Stay abilities on `wp_abilities_api_init`.
     */
    public static function register_abilities(): void
    {
        if (!McpPluginSettings::is_enabled()) {
            return;
        }
        $registrar = ContainerFactory::get_container()->get(AbilityRegistrar::class);
        $registrar->register_all();
    }
    /**
     * Hook callback: boot `ameliastay-mcp-server` HTTP route on `rest_api_init` priority 15.
     */
    public static function register_http_server(): void
    {
        if (!McpPluginSettings::is_enabled()) {
            return;
        }
        $registrar = ContainerFactory::get_container()->get(AbilityRegistrar::class);
        AmeliaStayMcpServerRegistrar::boot_server($registrar, \true);
    }
    /**
     * Register `wp ameliastay mcp serve` when running inside WP-CLI.
     */
    private static function register_cli_command(): void
    {
        if (!\defined('WP_CLI') || !\constant('WP_CLI') || !\class_exists('WP_CLI')) {
            return;
        }
        \WP_CLI::add_command('ameliastay mcp', McpStdioCliCommand::class);
    }
}
