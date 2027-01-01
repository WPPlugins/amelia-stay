<?php

/**
 * Registers the scheduled tasks built by the DI container.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Bootstrap;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Container\ContainerFactory;
use AmeliaStay\Infrastructure\Scheduler\TaskRegistry;
use Throwable;
/**
 * Hooks and schedules core and module container tasks, isolating each task's failure.
 *
 * Runs after module boot, so recurrences a module adds to cron_schedules in boot()
 * exist when its tasks are scheduled.
 */
final class ContainerTaskBootstrap
{
    /**
     * Register every container task; one that cannot be built or scheduled does not
     * stop later tasks, including those contributed by other modules.
     */
    public static function register(): void
    {
        try {
            $task_classes = TaskRegistry::container_task_classes();
        } catch (Throwable $e) {
            self::report('container tasks', $e);
            return;
        }
        foreach ($task_classes as $task_class) {
            try {
                TaskRegistry::register_container_task(ContainerFactory::get_container()->get($task_class));
            } catch (Throwable $e) {
                self::report($task_class, $e);
            }
        }
    }
    /**
     * Report a registration failure without aborting boot.
     *
     * @param string    $task Task class, or a description when no class is known.
     * @param Throwable $e    Failure.
     */
    private static function report(string $task, Throwable $e): void
    {
        \wp_trigger_error(__CLASS__ . '::register', \esc_html(\sprintf(
            /* translators: 1: task class name, 2: error message */
            \__('Amelia Stay: scheduled task %1$s could not be registered: %2$s', 'amelia-stay'),
            $task,
            $e->getMessage()
        )));
    }
}
