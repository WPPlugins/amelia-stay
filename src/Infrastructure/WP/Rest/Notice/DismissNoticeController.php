<?php

/**
 * REST endpoint for permanently dismissing an admin notice.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Notice;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Notice\DismissNoticeService;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;
/** Handles the per-user admin notice dismissal request. */
final class DismissNoticeController extends AbstractController
{
    /**
     * @var DismissNoticeService
     * @readonly
     */
    private DismissNoticeService $notices;
    protected const REST_BASE = 'notices';
    /**
     * Constructor.
     *
     * @param DismissNoticeService $notices Notice service.
     */
    public function __construct(DismissNoticeService $notices)
    {
        $this->notices = $notices;
        parent::__construct();
    }
    /**
     * Register the authenticated dismissal endpoint.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_route('(?P<id>[a-z0-9-]+)/dismiss', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('dismiss')), Capabilities::MANAGE_SETTINGS);
    }
    /**
     * Dismiss the notice named in the URL for the signed-in user.
     *
     * @param WP_REST_Request $request Current request.
     */
    public function dismiss(WP_REST_Request $request): WP_REST_Response
    {
        return $this->execute_with_error_handling(function () use ($request): WP_REST_Response {
            $id = $request->get_url_params()['id'] ?? '';
            if (!$this->notices->dismiss(\get_current_user_id(), $id)) {
                return $this->error('ameliastay_unknown_notice', \__('Unknown admin notice.', 'amelia-stay'), 404);
            }
            return $this->success(array('dismissed' => \true));
        }, 'rest:notices');
    }
}
