<?php

/**
 * Optional module contract: settings the module owns.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Module;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\WP\Options\PluginSettingsField;
/**
 * A module that implements it registers keys of the plugin settings for the blog it is
 * accepted on. It is a separate interface, so modules that own no setting need no change.
 */
interface SettingsFieldProviderInterface
{
    /**
     * Settings the module owns.
     *
     * @return list<PluginSettingsField>
     */
    public function settings_fields(): array;
}
