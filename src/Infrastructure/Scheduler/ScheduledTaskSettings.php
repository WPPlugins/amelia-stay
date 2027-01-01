<?php

/**
 * Admin read/write access to scheduled task enabled flags and last-run status.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\Scheduler;

defined( 'ABSPATH' ) || exit;

/**
 * Holds every task instance (registry tasks plus container-built ones) for the
 * admin settings REST. Toggles write the per-task `ameliastay_task_enabled_{hook}`
 * option; nothing here touches the settings JSON.
 */
final class ScheduledTaskSettings
{
    /**
     * Tasks keyed by hook, in display order.
     *
     * @var array<string, AbstractScheduledTask>
     */
    private array $tasks = array();
    /**
     * Constructor.
     *
     * @param AbstractScheduledTask[] $tasks Task instances in display order.
     */
    public function __construct(array $tasks)
    {
        foreach ($tasks as $task) {
            $this->tasks[$task->get_hook()] = $task;
        }
    }
    /**
     * Known hooks in display order.
     *
     * @return list<string>
     */
    public function hooks(): array
    {
        return \array_keys($this->tasks);
    }
    /**
     * Whether a hook belongs to a known task.
     *
     * @param string $hook Task hook.
     */
    public function has(string $hook): bool
    {
        return isset($this->tasks[$hook]);
    }
    /**
     * Status rows for every task.
     *
     * @return list<array{hook: string, label: string, description: string, schedule: string, enabled: bool, last_run_at: string|null, last_status: string|null, last_result: string|null, last_failed_items: int|null, last_error: string|null, last_duration_ms: int|null}>
     */
    public function all(): array
    {
        $rows = array();
        foreach ($this->tasks as $task) {
            $log = $task->get_last_execution_log();
            $result = null;
            if (null !== $log) {
                $status = $log['status'];
                $result = \in_array($status, array(\AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask::STATUS_SUCCESS, \AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask::STATUS_COMPLETED_WITH_ERRORS), \true) ? $status : \AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask::STATUS_FAILED;
            }
            $rows[] = array(
                'hook' => $task->get_hook(),
                'label' => $task->get_label(),
                'description' => $task->get_description(),
                'schedule' => $task->get_schedule(),
                'enabled' => $task->is_enabled(),
                'last_run_at' => null === $log ? null : $log['last_run_at'],
                // Pro 1.2.1 validates last_status against a two-value enum.
                'last_status' => \AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask::STATUS_COMPLETED_WITH_ERRORS === $result ? \AmeliaStay\Infrastructure\Scheduler\AbstractScheduledTask::STATUS_FAILED : $result,
                'last_result' => $result,
                'last_failed_items' => $log['failed_items'] ?? null,
                'last_error' => null === $log ? null : $log['error_message'],
                'last_duration_ms' => null === $log ? null : $log['duration_ms'],
            );
        }
        return $rows;
    }
    /**
     * Persist one task's enabled flag.
     *
     * @param string $hook    Known task hook.
     * @param bool   $enabled Whether the task may run.
     *
     * @throws \InvalidArgumentException When the hook is unknown.
     */
    public function set_enabled(string $hook, bool $enabled): void
    {
        if (!isset($this->tasks[$hook])) {
            throw new \InvalidArgumentException(\sprintf('Unknown scheduled task "%s".', \esc_html($hook)));
        }
        $this->tasks[$hook]->set_enabled($enabled);
    }
}
