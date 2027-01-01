<?php

/**
 * Creates the tables of the optional modules and contains their failures.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Module\ProModuleRegistry;
use AmeliaStay\Infrastructure\Persistence\Schema\ModuleSchemaManager;
/** A module without its tables is left out of the request; the plugin itself keeps working. */
final class ModuleSchemaBootstrap
{
    /** Transient holding the failure messages by module class during the retry delay. */
    public const FAILURE_BACKOFF_KEY = 'ameliastay_module_schema_failure';
    private const FAILURE_BACKOFF_SECONDS = 300;
    /**
     * Bring the module tables into place after core's own and before the container is built.
     *
     * @param ProModuleRegistry $registry Modules of the current site.
     */
    public static function upgrade(ProModuleRegistry $registry): void
    {
        $manager = new ModuleSchemaManager();
        $pending = $manager->pending($registry->all());
        if (array() === $pending) {
            return;
        }
        $recent = \get_transient(self::FAILURE_BACKOFF_KEY);
        $recent = \is_array($recent) ? $recent : array();
        $result = $manager->install(\array_values(\array_filter($pending, static fn(object $module): bool => !isset($recent[\get_class($module)]))));
        if (array() !== $result['failed']) {
            $recent = \array_merge($recent, $result['failed']);
            \set_transient(self::FAILURE_BACKOFF_KEY, $recent, self::FAILURE_BACKOFF_SECONDS);
        }
        foreach ($result['locked'] as $module) {
            $registry->refuse($module, 'Another request is creating the tables of the module.');
        }
        foreach ($pending as $module) {
            $message = $recent[\get_class($module)] ?? null;
            if (null !== $message) {
                $registry->refuse(\get_class($module), $message);
                self::register_notice($message);
            }
        }
    }
    /**
     * Tell administrators why the features are missing.
     *
     * @param string $error Database error.
     */
    private static function register_notice(string $error): void
    {
        $notice = static function () use ($error): void {
            if (\current_user_can('manage_options')) {
                $message = \sprintf(
                    /* translators: %s: database error. */
                    \__('Amelia Stay could not create the database tables of an add-on, so some of its features are turned off. Ask your administrator to resolve the database error, then wait up to five minutes and reload. Error: %s', 'amelia-stay'),
                    $error
                );
                echo '<div class="notice notice-error"><p>' . \esc_html($message) . '</p></div>';
            }
        };
        \add_action('admin_notices', $notice);
        \add_action('network_admin_notices', $notice);
    }
}
