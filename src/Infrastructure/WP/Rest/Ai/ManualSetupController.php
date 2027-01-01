<?php

/**
 * Manual setup endpoint.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Ai;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\AiSetup\Service\AiPlanApplyService;
use AmeliaStay\Application\AiSetup\Service\ManualSetupPlanBuilder;
use AmeliaStay\Domain\Finance\Service\CancellationPolicyPresets;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * POST /admin/setup/manual — the "Set up manually" form. Builds the same operations the AI plan
 * carries and applies them through the same runner; works without the AI platform.
 *
 * Body: `{ property: { name, type, address?, city?, country_code, timezone, currency, check_in?,
 * check_out?, notification_email? }, room_types: [{ name, max_occupancy, base_occupancy?, units,
 * price }, …], policy?: 'flexible' | 'moderate' | 'strict', tax?: { name, rate_percent } }`.
 * Data: the apply receipt `{ plan_id: 'manual', outcome, created, updated, errors, applied_at }`.
 */
final class ManualSetupController extends \AmeliaStay\Infrastructure\WP\Rest\Ai\AbstractAiController
{
    /**
     * @var AiPlanApplyService
     * @readonly
     */
    private AiPlanApplyService $apply;
    /**
     * @var ManualSetupPlanBuilder
     * @readonly
     */
    private ManualSetupPlanBuilder $builder;
    /** REST resource base: /admin/setup/… */
    protected const REST_BASE = 'setup';
    /** Logger channel. */
    protected const LOG_CHANNEL = 'rest:setup';
    /** Error code for a body that is not `{ property: {…}, room_types: [{…}, …], policy?, tax?: {…}|null }`. */
    public const ERROR_INVALID_REQUEST = 'ameliastay_setup_invalid_request';
    /**
     * Constructor.
     *
     * @param AiPlanApplyService     $apply   Apply service (one setup per site).
     * @param ManualSetupPlanBuilder $builder Form → apply operations.
     */
    public function __construct(AiPlanApplyService $apply, ManualSetupPlanBuilder $builder)
    {
        $this->apply = $apply;
        $this->builder = $builder;
        parent::__construct();
    }
    /**
     * Register routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('manual', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('apply_manual')), Capabilities::MANAGE_SETTINGS);
    }
    /**
     * POST /admin/setup/manual.
     *
     * 400 when the body has the wrong structure, 422 with `data.fields` (form path → message) when
     * a field is invalid, 409 `ALREADY_SET_UP` when the site has a property or `APPLY_IN_PROGRESS`
     * while another setup is being applied, else the receipt.
     *
     * @param WP_REST_Request $request Request.
     */
    public function apply_manual(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $form = self::sanitized_form($request->get_json_params());
            if (null === $form) {
                return $this->error(self::ERROR_INVALID_REQUEST, \__('Send the property as a JSON object and the room types as a list of objects.', 'amelia-stay'), 400);
            }
            return $this->platform_response($this->apply->apply_manual($this->builder->build($form)));
        }, self::LOG_CHANNEL);
    }
    /**
     * The form with every string sanitized, or null when its structure is wrong.
     *
     * @param mixed $body Decoded JSON body.
     *
     * @return array{property:array<string,mixed>,room_types:list<array<string,mixed>>,tax:array<string,mixed>|null,policy:string|null}|null
     */
    private static function sanitized_form($body): ?array
    {
        $tax = \is_array($body) ? $body['tax'] ?? null : null;
        $rooms = \is_array($body) ? self::room_type_rows($body['room_types'] ?? null) : null;
        $policy = \is_array($body) ? $body['policy'] ?? null : null;
        if (!self::is_form_shape($body, $rooms, $tax)) {
            return null;
        }
        return array('property' => self::sanitized_fields($body['property']), 'room_types' => array_map(array(self::class, 'sanitized_fields'), $rooms), 'tax' => null === $tax ? null : self::sanitized_fields($tax), 'policy' => self::policy($policy));
    }
    /**
     * The preset as the builder reads it, checked before any sanitizing (which could empty an
     * unknown value into the default): a preset, null for none or blank, else `false`, which the
     * builder reports on `policy`.
     *
     * @param mixed $policy `policy` of the body.
     * @return string|false|null
     */
    private static function policy($policy)
    {
        $value = \is_string($policy) ? \trim($policy) : $policy;
        if (null === $value || '' === $value) {
            return null;
        }
        return CancellationPolicyPresets::is_preset($value) ? (string) $value : \false;
    }
    /**
     * Whether the body is `{ property: {…}, room_types: [{…}, …], tax?: {…}|null }`.
     *
     * @param mixed                   $body  Decoded JSON body.
     * @param list<array<mixed>>|null $rooms Room type rows, null when malformed.
     * @param mixed                   $tax   `tax` of the body.
     */
    private static function is_form_shape($body, ?array $rooms, $tax): bool
    {
        return \is_array($body) && \is_array($body['property'] ?? null) && null !== $rooms && (null === $tax || \is_array($tax));
    }
    /**
     * The room types when they are a list of objects, else null. How many there may be is the
     * builder's to say, with a message for the form.
     *
     * @param mixed $rooms `room_types` of the body.
     *
     * @return list<array<mixed>>|null
     */
    private static function room_type_rows($rooms): ?array
    {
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
        if (!\is_array($rooms) || !$arrayIsListFunction($rooms)) {
            return null;
        }
        foreach ($rooms as $room) {
            if (!\is_array($room)) {
                return null;
            }
        }
        return $rooms;
    }
    /**
     * Scalar fields of one section: strings through `sanitize_text_field`, numbers as they are,
     * anything else as null (the builder then reports the field).
     *
     * @param array<mixed> $fields Section.
     *
     * @return array<string,mixed>
     */
    private static function sanitized_fields(array $fields): array
    {
        $sanitized = array();
        foreach ($fields as $key => $value) {
            if (!\is_string($key)) {
                continue;
            }
            switch (\true) {
                case \is_string($value):
                    $sanitized[\sanitize_key($key)] = \sanitize_text_field($value);
                    break;
                case \is_int($value):
                case \is_float($value):
                    $sanitized[\sanitize_key($key)] = $value;
                    break;
                default:
                    $sanitized[\sanitize_key($key)] = null;
                    break;
            }
        }
        return $sanitized;
    }
}
