<?php

/**
 * Shared REST actions for property gateway settings.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Payment;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Infrastructure\Payment\Settings\GatewaySettingsResult;
use AmeliaStay\Infrastructure\WP\Rest\FieldErrorEnvelope;
use WP_REST_Request;
use WP_REST_Response;
/** Maps gateway settings and disconnect outcomes to the common REST envelope. */
trait GatewaySettingsActions
{
    /**
     * Read one gateway's settings.
     *
     * @param string          $gateway Gateway name.
     * @param WP_REST_Request $request REST request.
     */
    protected function read_gateway_settings(string $gateway, WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): WP_REST_Response => $this->gateway_settings_response($this->gateway_settings->read($gateway, (int) $request->get_param('property_id'))), 'payment');
    }
    /**
     * Save the sent fields of one gateway; a field that is missing or null is not sent.
     *
     * @param string          $gateway Gateway name.
     * @param WP_REST_Request $request REST request.
     */
    protected function save_gateway_settings(string $gateway, WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($gateway, $request): WP_REST_Response {
            $registry = \AmeliaStay\Infrastructure\Container\ContainerFactory::get_container()->get(\AmeliaStay\Application\Payment\Service\PaymentGatewayRegistry::class);
            $fields = (($nullsafeVariable1 = $registry->get($gateway)) ? $nullsafeVariable1->metadata->settings_fields : null) ?? array();
            $input = array();
            foreach ($fields as $field) {
                $input[$field] = $request->get_param($field);
            }
            return $this->gateway_settings_response($this->gateway_settings->save($gateway, (int) $request->get_param('property_id'), $input));
        }, 'payment');
    }
    /**
     * Disconnect one gateway's account and answer with its settings and `disconnect`.
     *
     * @param string                $gateway    Gateway name.
     * @param WP_REST_Request       $request    REST request.
     * @param callable(int):?string $disconnect Disconnects the property; null when it does not exist.
     * @param string                $failed     Result that means nothing changed at the middleware.
     * @param string                $code       Error code when nothing changed.
     * @param string                $message    Translated error message when nothing changed.
     */
    protected function disconnect_gateway(string $gateway, WP_REST_Request $request, callable $disconnect, string $failed, string $code, string $message): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($gateway, $request, $disconnect, $failed, $code, $message): WP_REST_Response {
            $property_id = (int) $request->get_param('property_id');
            $result = $disconnect($property_id);
            if (null === $result) {
                return $this->error('ameliastay_property_not_found', \__('Property not found.', 'amelia-stay'), 404);
            }
            if ($failed === $result) {
                return $this->error($code, $message, 502);
            }
            $settings = $this->gateway_settings->read($gateway, $property_id);
            if (GatewaySettingsResult::OK !== $settings->outcome) {
                return $this->gateway_settings_response($settings);
            }
            return $this->success($settings->settings + array('disconnect' => $result));
        }, 'payment');
    }
    /**
     * Map a gateway settings outcome onto the REST envelope.
     *
     * Invalid fields answer 422 in the same per-field shape as `PUT /admin/settings/{section}`.
     *
     * @param GatewaySettingsResult $result Outcome of the request.
     */
    protected function gateway_settings_response(GatewaySettingsResult $result): WP_REST_Response
    {
        if (GatewaySettingsResult::OK === $result->outcome) {
            return $this->success($result->settings);
        }
        if (GatewaySettingsResult::INVALID === $result->outcome) {
            list($first, $rest) = FieldErrorEnvelope::split($result->errors);
            return $this->error(FieldErrorEnvelope::CODE, \__('Some settings are invalid.', 'amelia-stay'), 422, $rest, $first);
        }
        if (GatewaySettingsResult::NOT_FOUND === $result->outcome) {
            return $this->error('ameliastay_property_not_found', \__('Property not found.', 'amelia-stay'), 404);
        }
        return $this->error('ameliastay_payment_settings_save_failed', \__('Failed to save payment settings.', 'amelia-stay'), 500);
    }
    /**
     * Optional body field without WordPress arg validation.
     *
     * The handler validates every field itself, so all errors come back in the per-field shape.
     *
     * @param string $description Translated field description.
     * @return array<string,mixed>
     */
    protected static function settings_arg(string $description): array
    {
        return array('description' => $description, 'required' => \false);
    }
}
