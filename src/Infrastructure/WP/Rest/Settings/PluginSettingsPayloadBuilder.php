<?php

/**
 * Builds the admin settings REST response bodies.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Settings;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Scheduler\ScheduledTaskSettings;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsFields;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsSections;
use AmeliaStay\Infrastructure\WP\Options\UsageTrackingSettings;
/**
 * Groups a normalized settings array by section and appends the read-only
 * WordPress hints and email fallbacks the Settings page shows next to the fields.
 */
final class PluginSettingsPayloadBuilder
{
    /**
     * @var ScheduledTaskSettings
     */
    private ScheduledTaskSettings $tasks;
    /**
     * Usage tracking consent source.
     *
     * @var UsageTrackingSettings
     */
    private UsageTrackingSettings $usage_tracking;
    /**
     * Constructor.
     *
     * @param ScheduledTaskSettings      $tasks          Scheduled task status source.
     * @param UsageTrackingSettings|null $usage_tracking Usage tracking consent source.
     */
    public function __construct(ScheduledTaskSettings $tasks, ?UsageTrackingSettings $usage_tracking = null)
    {
        $this->tasks = $tasks;
        $this->usage_tracking = $usage_tracking ?? new UsageTrackingSettings();
    }
    /**
     * Full GET body: every section plus read-only hints, fallbacks and overrides.
     *
     * @param array<string, mixed> $normalized Output of {@see \AmeliaStay\Infrastructure\WP\Options\PluginSettingsStore::read()}.
     * @return array<string, array<string, mixed>|object>
     */
    public function build_all(array $normalized): array
    {
        $body = array();
        foreach (PluginSettingsSections::names() as $section) {
            $body[$section] = $this->build_section($section, $normalized);
        }
        $body['wordpress'] = array('date_format' => (string) \get_option('date_format', 'F j, Y'), 'time_format' => (string) \get_option('time_format', 'g:i a'), 'start_of_week' => (int) \get_option('start_of_week', 1), 'timezone_string' => (string) \get_option('timezone_string', ''));
        $body['fallbacks'] = array('admin_email' => (string) \get_option('admin_email', ''), 'blogname' => \wp_specialchars_decode((string) \get_bloginfo('name'), \ENT_QUOTES));
        // Values in effect instead of the stored ones (wp-config constants) of the module fields that have one.
        $body['overrides'] = (object) PluginSettingsFields::overrides();
        return $body;
    }
    /**
     * One section in key order; virtual keys (`scheduled_tasks`, `usage_tracking_enabled`)
     * are read live from their dedicated option stores. Module keys are present only while a
     * module on this blog registers them ({@see PluginSettingsFields}).
     *
     * @param string               $section    Known section name.
     * @param array<string, mixed> $normalized Normalized settings array.
     * @return array<string, mixed>
     */
    public function build_section(string $section, array $normalized): array
    {
        $out = array();
        foreach (PluginSettingsSections::keys_for($section) as $key) {
            if (PluginSettingsSections::SCHEDULED_TASKS_KEY === $key) {
                $out[$key] = $this->tasks->all();
                continue;
            }
            if (PluginSettingsSections::USAGE_TRACKING_KEY === $key) {
                $out[$key] = $this->usage_tracking->is_enabled();
                continue;
            }
            $out[$key] = $normalized[$key] ?? null;
        }
        return $out;
    }
}
