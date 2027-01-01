<?php

/**
 * Admin settings REST container registrations.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Container\Binding\Rest;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask;
use AmeliaStay\Infrastructure\Scheduler\ScheduledTaskSettings;
use AmeliaStay\Infrastructure\Scheduler\TaskRegistry;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsStore;
use AmeliaStay\Infrastructure\WP\Options\UsageTrackingSettings;
use AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsController;
use AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsPayloadBuilder;
use AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsSectionValidator;
use AmeliaStayVendor\League\Container\Container;
/**
 * Wires {@see PluginSettingsController} and the scheduled task view it needs.
 *
 * The two container-built tasks are resolved lazily inside the closure so route
 * registration never constructs payment services.
 */
final class SettingsRestBindings
{
    /**
     * Register bindings.
     *
     * @param Container $container DI container.
     */
    public static function register(Container $container): void
    {
        $container->addShared(ScheduledTaskSettings::class, static function () use ($container): ScheduledTaskSettings {
            $tasks = TaskRegistry::all_tasks();
            foreach (TaskRegistry::container_task_classes() as $task_class) {
                $task = $container->get($task_class);
                if ($task instanceof AbstractScheduledTask) {
                    $tasks[] = $task;
                }
            }
            return new ScheduledTaskSettings($tasks);
        });
        $container->add(PluginSettingsStore::class);
        $container->add(UsageTrackingSettings::class);
        $container->add(PluginSettingsSectionValidator::class);
        $container->add(PluginSettingsPayloadBuilder::class, static fn(): PluginSettingsPayloadBuilder => new PluginSettingsPayloadBuilder($container->get(ScheduledTaskSettings::class), $container->get(UsageTrackingSettings::class)));
        $container->add(PluginSettingsController::class)->addArgument(PluginSettingsStore::class)->addArgument(ScheduledTaskSettings::class)->addArgument(PluginSettingsPayloadBuilder::class)->addArgument(PluginSettingsSectionValidator::class)->addArgument(UsageTrackingSettings::class);
    }
}
