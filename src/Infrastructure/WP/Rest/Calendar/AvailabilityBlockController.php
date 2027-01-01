<?php

/**
 * Admin REST API for room and accommodation type blocks.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Calendar;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Availability\Service\AvailabilityBlockService;
use AmeliaStay\Domain\Availability\Entity\AvailabilityBlock;
use AmeliaStay\Domain\Exception\AccommodationException;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/**
 * Property-scoped create, read, change, delete and conflict preview of blocks. The property in
 * the URL must own the block; ids of the same name in the query or the body are ignored. A change
 * or a delete may send the `version` it was based on; a block changed meanwhile (by staff or by a
 * calendar sync) answers 409. A field with a malformed value answers 422, and a body field that
 * cannot be set here (`source`, for example) 400.
 */
final class AvailabilityBlockController extends AbstractController
{
    /**
     * @var AvailabilityBlockService
     */
    private AvailabilityBlockService $blocks;
    /**
     * REST base path.
     *
     * @var string
     */
    protected const REST_BASE = 'properties/(?P<property_id>[\d]+)/blocks';
    /** Body fields of a create, a change and a preview; the ids are those of the URL or the previewed block. */
    private const BODY_FIELDS = array('property_id', 'id', 'version', 'accommodation_type_id', 'accommodation_id', 'start_date', 'end_date', 'notes');
    /**
     * Constructor.
     *
     * @param AvailabilityBlockService $blocks Block workflow.
     */
    public function __construct(AvailabilityBlockService $blocks)
    {
        $this->blocks = $blocks;
        parent::__construct();
    }
    /**
     * Register capability and nonce-protected routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $property = array('property_id' => self::property_id_param_schema(\true));
        $item = $property + array('id' => self::id_param_schema());
        $routes->register_admin_routes('', array(array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('create_block'), 'args' => $property)), Capabilities::MANAGE_ACCOMMODATIONS);
        $routes->register_admin_routes('preview', array(array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('preview_block'), 'args' => $property)), Capabilities::MANAGE_ACCOMMODATIONS);
        $routes->register_admin_routes('(?P<id>[\d]+)', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('get_block'), 'args' => $item), array('methods' => WP_REST_Server::EDITABLE, 'callback' => $routes->callback('update_block'), 'args' => $item), array('methods' => WP_REST_Server::DELETABLE, 'callback' => $routes->callback('delete_block'), 'args' => $item)), Capabilities::MANAGE_ACCOMMODATIONS);
    }
    /**
     * Return one block.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function get_block(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): array => array('block' => $this->block_payload($this->blocks->get($this->url_id($request, 'property_id'), $this->url_id($request, 'id')))), 'accommodation');
    }
    /**
     * Create a block.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function create_block(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): WP_REST_Response => $this->success($this->result($this->blocks->create($this->url_id($request, 'property_id'), $this->target($request), \get_current_user_id())), 201), 'accommodation');
    }
    /**
     * Change a block.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function update_block(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $version = $this->version($this->json_params($request));
            return $this->result($this->blocks->update($this->url_id($request, 'property_id'), $this->url_id($request, 'id'), $this->target($request), $version));
        }, 'accommodation');
    }
    /**
     * Conflicts of a new block, or of a change when the body names an `id`; nothing is saved.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function preview_block(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $id = $this->json_params($request)['id'] ?? null;
            if (null !== $id && (!\is_int($id) || $id < 1)) {
                throw self::invalid_field('id');
            }
            return $this->result($this->blocks->preview($this->url_id($request, 'property_id'), $id, $this->target($request)));
        }, 'accommodation');
    }
    /**
     * Delete a block; the version is a query parameter, because a DELETE request has no body.
     *
     * @param WP_REST_Request $request REST request.
     */
    public function delete_block(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): array {
            $this->blocks->delete($this->url_id($request, 'property_id'), $this->url_id($request, 'id'), $this->version($request->get_query_params()));
            return array('deleted' => \true);
        }, 'accommodation');
    }
    /**
     * Block, conflicts and whether the conflicts need a confirmation in the UI.
     *
     * @param array{block:AvailabilityBlock,conflicts:array{type_nights:list<array<string,mixed>>,room_nights:list<array<string,mixed>>}} $result Service result.
     * @return array<string,mixed>
     */
    private function result(array $result): array
    {
        $has_conflicts = array() !== $result['conflicts']['type_nights'] || array() !== $result['conflicts']['room_nights'];
        return array('block' => $this->block_payload($result['block']), 'conflicts' => $result['conflicts'], 'outcome' => $has_conflicts ? 'confirmation_required' : 'valid');
    }
    /**
     * Public block shape (no calendar connection data).
     *
     * @param AvailabilityBlock $block Block.
     * @return array<string,mixed>
     */
    private function block_payload(AvailabilityBlock $block): array
    {
        $payload = $block->to_array();
        unset($payload['created_by']);
        return $payload;
    }
    /**
     * Editable fields present in the JSON body; the workflow refuses values of another type.
     *
     * @param WP_REST_Request $request REST request.
     * @return array<string,mixed>
     * @throws AccommodationException When the body carries a field that cannot be set.
     */
    private function target(WP_REST_Request $request): array
    {
        $params = $this->json_params($request);
        $unknown = \array_diff(\array_map('strval', \array_keys($params)), self::BODY_FIELDS);
        if (array() !== $unknown) {
            $exception = AccommodationException::unsupported_field(\sanitize_key(\reset($unknown)));
            throw $exception;
        }
        $target = array();
        foreach (array('accommodation_type_id', 'accommodation_id') as $field) {
            if (\array_key_exists($field, $params)) {
                $target[$field] = $params[$field];
            }
        }
        foreach (array('start_date', 'end_date') as $field) {
            if (\array_key_exists($field, $params)) {
                $target[$field] = \is_string($params[$field]) ? \sanitize_text_field($params[$field]) : '';
            }
        }
        if (\array_key_exists('notes', $params)) {
            $target['notes'] = \is_string($params['notes']) ? \sanitize_textarea_field($params['notes']) : $params['notes'];
        }
        return $target;
    }
    /**
     * Id captured from the URL, which a query or body parameter of the same name does not replace.
     *
     * @param WP_REST_Request $request REST request.
     * @param string          $name Capture name.
     * @throws AccommodationException When it is not a positive integer.
     */
    private function url_id(WP_REST_Request $request, string $name): int
    {
        $id = \absint($request->get_url_params()[$name] ?? 0);
        if ($id < 1) {
            $exception = self::invalid_field($name);
            throw $exception;
        }
        return $id;
    }
    /**
     * Version a change or a delete is based on, or null when the client does not send one.
     *
     * @param array<string,mixed> $params Request parameters.
     * @throws AccommodationException When it is not a version: ignoring it would skip the check.
     */
    private function version(array $params): ?string
    {
        if (!\array_key_exists('version', $params)) {
            return null;
        }
        $version = \is_string($params['version']) ? \sanitize_text_field($params['version']) : '';
        if ('' === $version) {
            throw self::invalid_field('version');
        }
        return $version;
    }
    /**
     * Refusal of a malformed value.
     *
     * @param string $field Parameter name.
     */
    private static function invalid_field(string $field): AccommodationException
    {
        return new AccommodationException(\esc_html__('Invalid field value.', 'amelia-stay'), 'ameliastay_block_invalid_field', 422, array('field' => $field));
    }
    /**
     * Read the JSON object body.
     *
     * @param WP_REST_Request $request REST request.
     * @return array<string,mixed>
     * @throws AccommodationException When the body is not an object.
     */
    private function json_params(WP_REST_Request $request): array
    {
        $params = $request->get_json_params();
        if (!\is_array($params)) {
            throw new AccommodationException(\esc_html__('JSON request body is required.', 'amelia-stay'), 'ameliastay_block_invalid_payload', 422);
        }
        return $params;
    }
}
