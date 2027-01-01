<?php

/**
 * REST controller for admin plugin settings.
 *
 * @package AmeliaStay
 */
namespace AmeliaStay\Infrastructure\WP\Rest\Settings;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Logger\ChannelLoggerInterface;
use AmeliaStay\Infrastructure\Scheduler\ScheduledTaskSettings;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Options\PluginPageColumnSettingsNormalizer;
use AmeliaStay\Infrastructure\WP\Options\PluginSettings;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsNormalizer;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsSections;
use AmeliaStay\Infrastructure\WP\Options\PluginSettingsStore;
use AmeliaStay\Infrastructure\WP\Options\UsageTrackingSettings;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\FieldErrorEnvelope;
use AmeliaStay\Infrastructure\WP\Rest\Middleware\RateLimiterInterface;
use AmeliaStay\Infrastructure\WP\Rest\RequestValidation;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Admin settings endpoints under /admin/settings.
 */
final class PluginSettingsController extends AbstractController
{
    /**
     * @var PluginSettingsStore
     */
    private PluginSettingsStore $store;
    /**
     * @var ScheduledTaskSettings
     */
    private ScheduledTaskSettings $tasks;
    /**
     * @var PluginSettingsPayloadBuilder
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsPayloadBuilder $payload;
    /**
     * @var PluginSettingsSectionValidator
     */
    private \AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsSectionValidator $validator;
    /**
     * REST resource base path relative to namespace.
     *
     * @var string
     */
    protected const REST_BASE = 'settings';
    /**
     * Usage tracking consent wrapper.
     *
     * @var UsageTrackingSettings
     */
    private UsageTrackingSettings $usage_tracking;
    /**
     * Constructor.
     *
     * @param PluginSettingsStore            $store          Settings JSON read/merge/write path.
     * @param ScheduledTaskSettings          $tasks          Scheduled task flags and status.
     * @param PluginSettingsPayloadBuilder   $payload        Response body builder.
     * @param PluginSettingsSectionValidator $validator      Strict section validator.
     * @param UsageTrackingSettings|null     $usage_tracking Optional usage tracking settings wrapper.
     * @param RateLimiterInterface|null      $rate_limiter   Optional rate limiter.
     * @param ChannelLoggerInterface|null    $logger         Optional logger.
     */
    public function __construct(PluginSettingsStore $store, ScheduledTaskSettings $tasks, \AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsPayloadBuilder $payload, \AmeliaStay\Infrastructure\WP\Rest\Settings\PluginSettingsSectionValidator $validator, ?UsageTrackingSettings $usage_tracking = null, ?RateLimiterInterface $rate_limiter = null, ?ChannelLoggerInterface $logger = null)
    {
        $this->store = $store;
        $this->tasks = $tasks;
        $this->payload = $payload;
        $this->validator = $validator;
        parent::__construct($rate_limiter, $logger);
        $this->usage_tracking = $usage_tracking ?? new UsageTrackingSettings();
    }
    /**
     * Register routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('page-columns/(?P<page>[A-Za-z0-9_]+)', array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('update_page_columns'), 'args' => array('page' => array('description' => \__('Editable table page key.', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'sanitize_callback' => 'sanitize_text_field', 'validate_callback' => function (string $page): bool {
            return \array_key_exists($page, PluginPageColumnSettingsNormalizer::defaults());
        }))), Capabilities::MANAGE_SETTINGS);
        $routes->register_admin_routes('', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_settings'))), Capabilities::MANAGE_SETTINGS);
        $routes->register_admin_route('(?P<section>[a-z]+)', array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('update_section'), 'args' => array('section' => array('description' => \__('Settings section.', 'amelia-stay'), 'type' => 'string', 'required' => \true, 'enum' => PluginSettingsSections::names(), 'sanitize_callback' => 'sanitize_text_field', 'validate_callback' => RequestValidation::enum(PluginSettingsSections::names())))), Capabilities::MANAGE_SETTINGS);
    }
    /**
     * Read every exposed setting grouped by section, plus WordPress hints and fallbacks.
     */
    public function get_settings(): WP_REST_Response
    {
        return $this->execute_with_error_handling(function (): WP_REST_Response {
            return $this->success($this->payload->build_all($this->store->read()));
        }, 'settings');
    }
    /**
     * Partially update one section; invalid fields answer 422 and persist nothing.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function update_section(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $section = (string) $request->get_param('section');
            if (!PluginSettingsSections::is_section($section)) {
                return $this->error('ameliastay_invalid_settings_section', \__('Unknown settings section.', 'amelia-stay'), 400);
            }
            $params = $request->get_json_params();
            $arrayIsListFunction = function (array $array): bool {
                if (function_exists('array_is_list')) {
                    return array_is_list($array);
                }
                if ($array === []) {
                    return \true;
                }
                $current_key = 0;
                foreach ($array as $key => $noop) {
                    if ($key !== $current_key) {
                        return \false;
                    }
                    ++$current_key;
                }
                return \true;
            };
            if (!\is_array($params) || array() === $params || $arrayIsListFunction($params)) {
                return $this->error('ameliastay_invalid_settings_payload', \__('Invalid settings payload. Expected a JSON object.', 'amelia-stay'), 400);
            }
            $validation = $this->validator->validate($section, $params, $this->tasks->hooks(), $this->store->read());
            if (!$validation->is_valid()) {
                return $this->invalid_fields_response($validation->errors);
            }
            if ($this->needs_administrator($validation->usage_tracking_enabled)) {
                return $this->error('ameliastay_usage_tracking_forbidden', \__('Only an administrator can turn usage tracking on or off.', 'amelia-stay'), 403);
            }
            $normalized = array() === $validation->values ? $this->store->read() : $this->store->update($validation->values);
            foreach ($validation->toggles as $toggle) {
                $this->tasks->set_enabled($toggle['hook'], $toggle['enabled']);
            }
            $this->apply_usage_tracking($validation->usage_tracking_enabled);
            return $this->success(array($section => $this->payload->build_section($section, $normalized)));
        }, 'settings');
    }
    /**
     * Update visible/order settings for a page table.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function update_page_columns(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $page = (string) $request->get_param('page');
            $params = $request->get_json_params();
            if (!isset($params['columns']) || !\is_array($params['columns'])) {
                return $this->error('ameliastay_invalid_columns', \__('Invalid columns payload. Expected an array.', 'amelia-stay'), 400);
            }
            $columns = $this->sanitize_columns_payload($params['columns']);
            $page_column_settings = PluginSettings::update_page_columns($page, $columns);
            return $this->success(array('pageColumnSettings' => $page_column_settings));
        }, 'settings');
    }
    /**
     * Store the tracking consent only when it changed: the General form always sends the flag,
     * and writing an unchanged value would dismiss the consent notice or record a decline.
     *
     * @param bool|null $enabled Requested consent, or null when the request did not send it.
     */
    private function apply_usage_tracking(?bool $enabled): void
    {
        if (null !== $enabled && $this->changes_usage_tracking($enabled)) {
            $this->usage_tracking->set_enabled($enabled);
        }
    }
    /**
     * Whether the request changes usage tracking and the user may not decide that for the site.
     *
     * @param bool|null $enabled Requested consent, null when it was not sent.
     */
    private function needs_administrator(?bool $enabled): bool
    {
        return $this->changes_usage_tracking($enabled) && !\current_user_can(UsageTrackingSettings::CAPABILITY);
    }
    /**
     * Whether the request turns usage tracking on or off; the stored value sent again does not.
     *
     * @param bool|null $enabled Requested consent, null when it was not sent.
     */
    private function changes_usage_tracking(?bool $enabled): bool
    {
        return null !== $enabled && $enabled !== $this->usage_tracking->is_enabled();
    }
    /**
     * 422 envelope: first field error in `errors[0].data`, the rest appended as further items.
     *
     * @param list<array{field: string, message: string}> $errors Collected field errors (non-empty).
     */
    private function invalid_fields_response(array $errors): WP_REST_Response
    {
        list($first, $rest) = FieldErrorEnvelope::split($errors);
        return $this->error(FieldErrorEnvelope::CODE, \__('Some settings are invalid.', 'amelia-stay'), 422, $rest, $first);
    }
    /**
     * Sanitize client-provided columns before passing to settings persistence.
     *
     * @param array<mixed> $columns Raw columns list.
     * @return list<array{prop:string,visible:bool}>
     */
    private function sanitize_columns_payload(array $columns): array
    {
        $sanitized = array();
        foreach ($columns as $column) {
            $column_data = \is_object($column) ? \get_object_vars($column) : $column;
            if (!\is_array($column_data)) {
                continue;
            }
            $prop = isset($column_data['prop']) ? \sanitize_key(\trim((string) $column_data['prop'])) : '';
            if ('' === $prop) {
                continue;
            }
            $sanitized[] = array('prop' => $prop, 'visible' => PluginSettingsNormalizer::coerce_bool($column_data['visible'] ?? \true));
        }
        return $sanitized;
    }
}
