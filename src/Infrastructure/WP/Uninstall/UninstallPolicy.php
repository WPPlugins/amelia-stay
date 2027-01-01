<?php

/**
 * Decides whether uninstall deletes the site's data.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Uninstall;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer;
/**
 * Reads `delete_data_on_uninstall` straight from the stored settings option.
 *
 * The settings loader is deliberately not used: it persists defaults when the
 * option is missing and rewrites invalid JSON, which would create the option
 * on a site where the plugin was never activated and overwrite a damaged row.
 * This class only reads.
 */
final class UninstallPolicy
{
    /**
     * Settings key holding the opt-in flag.
     */
    public const FLAG_KEY = 'delete_data_on_uninstall';
    /**
     * Whether the current site opted into data deletion.
     *
     * Only a stored boolean `true` deletes. A missing option, an empty or invalid
     * value, a missing key, `false` and non-boolean truthy values (`1`, `"1"`,
     * `"true"`, …) all keep the data.
     */
    public static function deletes_data(): bool
    {
        $stored = PluginSettingsNormalizer::decode_stored(\get_option(PluginSettings::OPTION_KEY, \false));
        return \true === ($stored[self::FLAG_KEY] ?? null);
    }
}
