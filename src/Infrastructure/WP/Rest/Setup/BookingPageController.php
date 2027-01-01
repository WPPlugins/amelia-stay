<?php

/**
 * Booking page setup endpoints.
 *
 * @package AmeliaStay
 */
declare (strict_types=1);
namespace AmeliaStay\Infrastructure\WP\Rest\Setup;

defined( 'ABSPATH' ) || exit;

use AmeliaStay\Application\Setup\Service\BookingPageService;
use AmeliaStay\Domain\Property\Repository\PropertyQueryFilter;
use AmeliaStay\Domain\Property\Repository\PropertyRepositoryInterface;
use AmeliaStay\Domain\Setup\ValueObject\BookingPage;
use AmeliaStay\Infrastructure\WP\Access\Capabilities;
use AmeliaStay\Infrastructure\WP\Rest\AbstractController;
use AmeliaStay\Infrastructure\WP\Rest\RouteDefinition;
use WP_REST_Response;
use WP_REST_Server;
/**
 * The last setup step's page, under /admin/setup/booking-page.
 *
 * - `GET` → `{ page: { id, status, url, preview_url, edit_url } | null }`.
 * - `POST` → creates the draft page for the site's property when there is none (409 without a
 *   property), else answers the existing one. Same data shape, `page` never null.
 * - `POST …/publish` → makes it live (404 when there is no page).
 */
final class BookingPageController extends AbstractController
{
    /**
     * @var BookingPageService
     * @readonly
     */
    private BookingPageService $pages;
    /**
     * @var PropertyRepositoryInterface
     * @readonly
     */
    private PropertyRepositoryInterface $properties;
    /** REST resource base: /admin/setup/… */
    protected const REST_BASE = 'setup';
    /** Logger channel. */
    protected const LOG_CHANNEL = 'rest:setup';
    /** Error code when the site has no property to book yet. */
    public const ERROR_NO_PROPERTY = 'ameliastay_setup_no_property';
    /**
     * Constructor.
     *
     * @param BookingPageService          $pages      Page use cases.
     * @param PropertyRepositoryInterface $properties Property persistence.
     */
    public function __construct(BookingPageService $pages, PropertyRepositoryInterface $properties)
    {
        $this->pages = $pages;
        $this->properties = $properties;
        parent::__construct();
    }
    /**
     * Register routes.
     *
     * @param RouteDefinition $routes Route metadata and deferred callbacks.
     */
    public static function register_route_definitions(RouteDefinition $routes): void
    {
        $routes->register_admin_routes('booking-page', array(array('methods' => WP_REST_Server::READABLE, 'callback' => $routes->callback('status')), array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('ensure'))), Capabilities::MANAGE_SETTINGS);
        $routes->register_admin_route('booking-page/dismiss-notice', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('dismiss_notice')), Capabilities::MANAGE_SETTINGS);
        $routes->register_admin_route('booking-page/publish', array('methods' => WP_REST_Server::CREATABLE, 'callback' => $routes->callback('publish')), Capabilities::MANAGE_SETTINGS);
    }
    /**
     * GET /admin/setup/booking-page.
     */
    public function status(): WP_REST_Response
    {
        return $this->execute_with_error_handling(function (): WP_REST_Response {
            $property_id = $this->property_id();
            return $this->success(array('page' => ($nullsafeVariable1 = $this->pages->status()) ? $nullsafeVariable1->to_array() : null, 'live' => $this->pages->is_live($property_id), 'notice' => $this->pages->needs_notice($property_id)));
        }, self::LOG_CHANNEL);
    }
    /**
     * POST /admin/setup/booking-page.
     */
    public function ensure(): WP_REST_Response
    {
        return $this->execute_with_error_handling(function (): WP_REST_Response {
            $property_id = $this->property_id();
            if (null === $property_id) {
                return $this->error(self::ERROR_NO_PROPERTY, \__('Set up your property before creating the booking page.', 'amelia-stay'), 409);
            }
            return $this->page_response($this->pages->ensure($property_id));
        }, self::LOG_CHANNEL);
    }
    /**
     * POST /admin/setup/booking-page/publish.
     */
    public function publish(): WP_REST_Response
    {
        return $this->execute_with_error_handling(fn(): WP_REST_Response => $this->page_response($this->pages->publish()), self::LOG_CHANNEL);
    }
    /**
     * Hide the "guests cannot book yet" notice for every user of the site.
     *
     * @return WP_REST_Response
     */
    public function dismiss_notice(): WP_REST_Response
    {
        return $this->execute_with_error_handling(function (): WP_REST_Response {
            $this->pages->dismiss_notice();
            return $this->success(array('notice' => \false));
        }, self::LOG_CHANNEL);
    }
    /**
     * The site's property (the setup creates exactly one), or null before the setup.
     */
    private function property_id(): ?int
    {
        $items = $this->properties->find_all(new PropertyQueryFilter(null, null, null, 1, 0))->all();
        $property = $items[0] ?? null;
        $id = null === $property ? null : $property->id();
        return null === $id || $id < 1 ? null : $id;
    }
    /**
     * `{ page }` as data.
     *
     * @param BookingPage|null $page Page.
     */
    private function page_response(?BookingPage $page): WP_REST_Response
    {
        return $this->success(array('page' => null === $page ? null : $page->to_array()));
    }
}
