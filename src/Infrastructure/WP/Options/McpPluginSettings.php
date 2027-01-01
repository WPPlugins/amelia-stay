<?php

/**
 * Whether AI assistants can use the plugin, and whether they may write.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Options;

defined( 'ABSPATH' ) || exit;

/** Both are on by default for users with the capability; site code restricts them with two filters. */
final class McpPluginSettings
{
    /**
     * Whether WordPress Abilities API and MCP server exposure is enabled.
     */
    public static function is_enabled(): bool
    {
        /**
         * Filters whether AI assistants can use Amelia Stay through the Abilities API and MCP.
         *
         * Return false to switch it off: `add_filter( 'ameliastay_mcp_enabled', '__return_false' );`
         * Add the filter in a plugin or must-use plugin; a theme loads too late.
         *
         * @param bool $enabled True.
         */
        return self::parse_optional_bool(\apply_filters('ameliastay_mcp_enabled', \true)) ?? \true;
    }
    /**
     * Whether MCP write abilities are blocked (read-only AI mode).
     */
    public static function is_readonly_mode(): bool
    {
        /**
         * Filters whether AI assistants may only read.
         *
         * Return true to hide and refuse every ability that changes data:
         * `add_filter( 'ameliastay_mcp_readonly_mode', '__return_true' );`
         *
         * @param bool $readonly False.
         */
        return self::parse_optional_bool(\apply_filters('ameliastay_mcp_readonly_mode', \false)) ?? \false;
    }
    /**
     * Parse an unambiguous scalar boolean flag, returning null for malformed values.
     *
     * @param mixed $value Raw setting value.
     */
    public static function parse_optional_bool($value): ?bool
    {
        if (\is_bool($value)) {
            return $value;
        }
        if (\is_int($value)) {
            switch ($value) {
                case 1:
                    return \true;
                case 0:
                    return \false;
                default:
                    return null;
            }
        }
        if (!\is_string($value)) {
            return null;
        }
        switch (\strtolower(\trim($value))) {
            case '1':
            case 'true':
            case 'yes':
            case 'on':
                return \true;
            case '0':
            case '':
            case 'false':
            case 'no':
            case 'off':
                return \false;
            default:
                return null;
        }
    }
}
